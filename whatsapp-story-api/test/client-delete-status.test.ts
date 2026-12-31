import assert from 'node:assert/strict'
import { test } from 'node:test'
import pino from 'pino'
import type { WASocket } from 'baileys'
import { WhatsAppClient } from '../src/client.js'
import { loadConfig } from '../src/config.js'
import type { ContactBook } from '../src/contacts.js'
import { ApiError } from '../src/errors.js'
import type { StatusStore, StoredStatus } from '../src/status-store.js'

function setup(fromMe: boolean) {
	const client = new WhatsAppClient(loadConfig({}), pino({ level: 'silent' }))
	const internal = client as unknown as {
		sock: WASocket
		statusStore: StatusStore
		contactBook: ContactBook
	}
	let sent: unknown
	let removed: string | undefined
	const status = {
		id: 'STATUS1',
		fromMe,
		key: { id: 'STATUS1', remoteJid: 'status@broadcast', participant: '99999@lid' }
	} as StoredStatus
	client.connection = 'open'
	internal.sock = {
		user: { id: '15550000009@s.whatsapp.net', lid: '99999@lid' },
		sendMessage: async (...args: unknown[]) => { sent = args; return { key: { id: 'REVOKE1' } } }
	} as unknown as WASocket
	internal.statusStore = {
		get: () => status,
		remove: (id: string) => { removed = id; return true }
	} as unknown as StatusStore
	internal.contactBook = {
		all: () => [],
		mappings: () => ({ lidToPn: {}, pnToLid: {} })
	} as unknown as ContactBook
	return { client, getSent: () => sent, getRemoved: () => removed }
}

test('deleteOwnStatus revokes and removes an own status', async () => {
	const { client, getSent, getRemoved } = setup(true)
	const result = await client.deleteOwnStatus('STATUS1')
	assert.deepEqual(result, { id: 'STATUS1' })
	const args = getSent() as [string, { delete: { id: string } }, { broadcast: boolean }]
	assert.equal(args[0], 'status@broadcast')
	assert.equal(args[1].delete.id, 'STATUS1')
	assert.equal(args[2].broadcast, true)
	assert.equal(getRemoved(), 'STATUS1')
})

test('deleteOwnStatus refuses to delete a contact status', async () => {
	const { client, getSent, getRemoved } = setup(false)
	await assert.rejects(
		() => client.deleteOwnStatus('STATUS1'),
		(error: unknown) => error instanceof ApiError && error.code === 'not_own_status'
	)
	assert.equal(getSent(), undefined)
	assert.equal(getRemoved(), undefined)
})
