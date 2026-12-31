import assert from 'node:assert/strict'
import path from 'node:path'
import { test } from 'node:test'
import type { AppConfig } from '../src/config.js'
import { isValidSessionId, sessionDirectories } from '../src/sessions.js'

const baseConfig = {
	authDir: path.resolve('./auth'),
	dataDir: path.resolve('./data'),
	sessionsDir: path.resolve('./sessions')
} as Pick<AppConfig, 'authDir' | 'dataDir' | 'sessionsDir'>

test('session ids are path-safe', () => {
	assert.equal(isValidSessionId('default'), true)
	assert.equal(isValidSessionId('work'), true)
	assert.equal(isValidSessionId('work_2-main'), true)
	assert.equal(isValidSessionId(''), false)
	assert.equal(isValidSessionId('../escape'), false)
	assert.equal(isValidSessionId('a/b'), false)
	assert.equal(isValidSessionId('.hidden'), false)
	assert.equal(isValidSessionId('has space'), false)
	assert.equal(isValidSessionId('a'.repeat(41)), false)
})

test('default session keeps AUTH_DIR and DATA_DIR', () => {
	const dirs = sessionDirectories(baseConfig, 'default')
	assert.equal(dirs.sessionDir, undefined)
	assert.equal(dirs.authDir, baseConfig.authDir)
	assert.equal(dirs.dataDir, baseConfig.dataDir)
})

test('extra sessions are isolated under SESSIONS_DIR/<id>', () => {
	const dirs = sessionDirectories(baseConfig, 'work')
	assert.equal(dirs.sessionDir, path.join(baseConfig.sessionsDir, 'work'))
	assert.equal(dirs.authDir, path.join(baseConfig.sessionsDir, 'work', 'auth'))
	assert.equal(dirs.dataDir, path.join(baseConfig.sessionsDir, 'work', 'data'))
})
