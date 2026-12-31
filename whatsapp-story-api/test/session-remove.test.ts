import assert from 'node:assert/strict'
import { promises as fs } from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import { test } from 'node:test'
import pino from 'pino'
import { SessionManager } from '../src/sessions.js'
import type { AppConfig } from '../src/config.js'

test('removal logs out an open socket, stops it and removes its private files', async () => {
    const root = await fs.mkdtemp(path.join(os.tmpdir(), 'ballighha-remove-'))
    try {
        const directory = path.join(root, 'sessions', 'work')
        await fs.mkdir(directory, { recursive: true })
        await fs.writeFile(path.join(directory, 'session.json'), '{}')
        const calls: string[] = []
        const client = { getState: () => ({ connection: 'open' }), logout: async () => { calls.push('logout') }, stop: async () => { calls.push('stop') } }
        const manager = new SessionManager({ authDir: path.join(root, 'auth'), dataDir: path.join(root, 'data'), sessionsDir: path.join(root, 'sessions') } as AppConfig, pino({ level: 'silent' }))
        const internal = manager as unknown as { sessions: Map<string, unknown>; entries: unknown[] }
        const entry = { id: 'work', default: false, client, sessionDir: directory }
        internal.sessions.set('work', entry); internal.entries.push(entry)
        await manager.removeSession('work')
        assert.deepEqual(calls, ['logout', 'stop'])
        await assert.rejects(fs.access(directory))
        assert.throws(() => manager.get('work'))
    } finally { await fs.rm(root, { recursive: true, force: true }) }
})

test('failed file cleanup retains the entry so deletion can be retried', async t => {
    const root = await fs.mkdtemp(path.join(os.tmpdir(), 'ballighha-remove-'))
    const manager = new SessionManager({ authDir: path.join(root, 'auth'), dataDir: path.join(root, 'data'), sessionsDir: path.join(root, 'sessions') } as AppConfig, pino({ level: 'silent' }))
    const client = { getState: () => ({ connection: 'close' }), stop: async () => {}, logout: async () => { throw new Error('must not logout offline') } }
    const internal = manager as unknown as { sessions: Map<string, unknown>; entries: unknown[] }
    const entry = { id: 'work', default: false, client, sessionDir: path.join(root, 'sessions', 'work') }
    internal.sessions.set('work', entry); internal.entries.push(entry)
    const mocked = t.mock.method(fs, 'rm', async () => { throw new Error('permission denied') })
    try {
        await assert.rejects(manager.removeSession('work'), /could not be deleted/)
        assert.equal(manager.get('work'), client)
    } finally {
        mocked.mock.restore()
        await fs.rm(root, { recursive: true, force: true })
    }
})
