/*
  +----------------------------------------------------------------------+
  | Copyright © The PHP Group and Contributors.                          |
  +----------------------------------------------------------------------+
  | This source file is subject to the Modified BSD License that is      |
  | bundled with this package in the file LICENSE, and is available      |
  | through the World Wide Web at <https://www.php.net/license/>.        |
  |                                                                      |
  | SPDX-License-Identifier: BSD-3-Clause                                |
  +----------------------------------------------------------------------+
  | Authors: Andrey Hristov <andrey@php.net>                             |
  |          Ulf Wendel <uw@php.net>                                     |
  |          Dmitry Stogov <dmitry@php.net>                              |
  +----------------------------------------------------------------------+
*/

#include "php.h"
#include "mysqlnd.h"
#include "mysqlnd_block_alloc.h"
#include "mysqlnd_debug.h"
#include "mysqlnd_priv.h"

/* Upper bound for the size of the blocks that are allocated to hold several chunks */
#define MYSQLND_MEMPOOL_MAX_BLOCK_SIZE (256 * 1024)

/* Rounds sizes that ZendMM serves with whole pages up to the page size, so that the
 * rounding is usable instead of being lost. */
static zend_always_inline size_t mysqlnd_mempool_round_block_size(size_t size)
{
	if (size > ZEND_MM_MAX_SMALL_SIZE && size <= ZEND_MM_MAX_LARGE_SIZE) {
		size = ZEND_MM_ALIGNED_SIZE_EX(size, ZEND_MM_PAGE_SIZE);
	}
	return size;
}

/* {{{ mysqlnd_mempool_get_chunk */
static void *
mysqlnd_mempool_get_chunk(MYSQLND_MEMORY_POOL * pool, size_t size)
{
	DBG_ENTER("mysqlnd_mempool_get_chunk");
#ifndef ZEND_TRACK_ARENA_ALLOC
	zend_arena *arena = pool->arena;
	const size_t aligned_size = ZEND_MM_ALIGNED_SIZE(size);

	if (UNEXPECTED(aligned_size > (size_t)(arena->end - arena->ptr))) {
		/* The unused rest of the current block is lost once a new block is started.
		 * zend_arena would start a block of the current block's size, which for chunks
		 * (rows) of several kilobytes leaves much of each block unused. Make the new
		 * block large enough for several chunks of this size instead. */
		const size_t header_size = ZEND_MM_ALIGNED_SIZE(sizeof(zend_arena));
		size_t block_size = (size_t)(arena->end - (char *) arena);
		if (aligned_size < MYSQLND_MEMPOOL_MAX_BLOCK_SIZE / 8) {
			block_size = MAX(block_size, aligned_size * 8 + header_size);
		}
		block_size = mysqlnd_mempool_round_block_size(MAX(block_size, aligned_size + header_size));

		zend_arena *new_arena = emalloc(block_size);
		new_arena->ptr = (char *) new_arena + header_size;
		new_arena->end = (char *) new_arena + block_size;
		new_arena->prev = arena;
		pool->arena = new_arena;
	}
#endif
	DBG_RETURN(zend_arena_alloc(&pool->arena, size));
}
/* }}} */


/* {{{ mysqlnd_mempool_create */
PHPAPI MYSQLND_MEMORY_POOL *
mysqlnd_mempool_create(size_t arena_size)
{
	zend_arena * arena;
	MYSQLND_MEMORY_POOL * ret;

	DBG_ENTER("mysqlnd_mempool_create");
	arena = zend_arena_create(mysqlnd_mempool_round_block_size(MAX(arena_size, ZEND_MM_ALIGNED_SIZE(sizeof(zend_arena)))));
	ret = zend_arena_alloc(&arena, sizeof(MYSQLND_MEMORY_POOL));
	ret->arena = arena;
	ret->checkpoint = NULL;
	ret->get_chunk = mysqlnd_mempool_get_chunk;
	DBG_RETURN(ret);
}
/* }}} */


/* {{{ mysqlnd_mempool_destroy */
PHPAPI void
mysqlnd_mempool_destroy(MYSQLND_MEMORY_POOL * pool)
{
	DBG_ENTER("mysqlnd_mempool_destroy");
	zend_arena_destroy(pool->arena);
	DBG_VOID_RETURN;
}
/* }}} */

/* {{{ mysqlnd_mempool_save_state */
PHPAPI void
mysqlnd_mempool_save_state(MYSQLND_MEMORY_POOL * pool)
{
	DBG_ENTER("mysqlnd_mempool_save_state");
	pool->checkpoint = zend_arena_checkpoint(pool->arena);
	DBG_VOID_RETURN;
}
/* }}} */

/* {{{ mysqlnd_mempool_restore_state */
PHPAPI void
mysqlnd_mempool_restore_state(MYSQLND_MEMORY_POOL * pool)
{
	DBG_ENTER("mysqlnd_mempool_restore_state");
#if ZEND_DEBUG
	ZEND_ASSERT(pool->checkpoint);
#endif
	if (pool->checkpoint) {
		zend_arena_release(&pool->arena, pool->checkpoint);
		pool->checkpoint = NULL;
	}
	DBG_VOID_RETURN;
}
/* }}} */
