import assert from 'node:assert/strict'
import { promises as fs } from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import { test } from 'node:test'
import { proto, type WAMessage } from 'baileys'
import pino from 'pino'
import { STATUS_TTL_SECONDS, StatusStore } from '../src/status-store.js'

const logger = pino({ level: 'silent' })

async function tempDir(): Promise<string> {
	return await fs.mkdtemp(path.join(os.tmpdir(), 'story-api-statuses-'))
}

function textStatus(
	id: string,
	timestamp: number,
	overrides: Partial<WAMessage> = {}
): WAMessage {
	return {
		key: { remoteJid: 'status@broadcast', fromMe: true, id },
		message: {
			extendedTextMessage: {
				text: 'Hello status',
				backgroundArgb: 0xff1d6ef5,
				font: 1
			}
		},
		messageTimestamp: timestamp,
		statusKind: 'personal',
		...overrides
	} as unknown as WAMessage
}

test('own text status is stored, listed, and survives a restart', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()
	store.ingestMessage(textStatus('s1', now), { source: 'api' })
	const listed = store.list()
	assert.equal(listed.length, 1)
	assert.equal(listed[0]?.type, 'text')
	assert.equal(listed[0]?.text, 'Hello status')
	assert.equal(listed[0]?.backgroundColor, '#1d6ef5')
	assert.equal(listed[0]?.font, 1)
	assert.equal(listed[0]?.expiresAt, now + STATUS_TTL_SECONDS)
	assert.equal(listed[0]?.source, 'api')
	await store.flush()

	const reloaded = new StatusStore(dir, logger)
	await reloaded.load()
	const again = reloaded.list()
	assert.equal(again.length, 1)
	assert.equal(again[0]?.id, 's1')
})

test('image, video, and audio media metadata are extracted', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()

	store.ingestMessage(
		{
			key: { remoteJid: 'status@broadcast', fromMe: true, id: 'img' },
			message: {
				imageMessage: {
					caption: 'Photo caption',
					mimetype: 'image/jpeg',
					fileLength: 1234,
					width: 800,
					height: 600,
					jpegThumbnail: new Uint8Array([1, 2, 3])
				}
			},
			messageTimestamp: now,
			statusKind: 'personal'
		} as unknown as WAMessage,
		{ source: 'sync' }
	)
	store.ingestMessage(
		{
			key: { remoteJid: 'status@broadcast', fromMe: true, id: 'vid' },
			message: {
				videoMessage: {
					caption: 'Video caption',
					mimetype: 'video/mp4',
					seconds: 12,
					fileLength: 5678
				}
			},
			messageTimestamp: now - 1,
			statusKind: 'personal'
		} as unknown as WAMessage,
		{ source: 'sync' }
	)
	store.ingestMessage(
		{
			key: { remoteJid: 'status@broadcast', fromMe: true, id: 'aud' },
			message: {
				audioMessage: {
					mimetype: 'audio/ogg; codecs=opus',
					seconds: 7,
					ptt: true
				}
			},
			messageTimestamp: now - 2,
			statusKind: 'personal'
		} as unknown as WAMessage,
		{ source: 'sync' }
	)

	const byId = new Map(store.list().map(status => [status.id, status]))
	assert.equal(byId.get('img')?.type, 'image')
	assert.equal(byId.get('img')?.caption, 'Photo caption')
	assert.equal(byId.get('img')?.media?.mimetype, 'image/jpeg')
	assert.equal(byId.get('img')?.media?.thumbnailBase64, Buffer.from([1, 2, 3]).toString('base64'))
	assert.equal(byId.get('vid')?.type, 'video')
	assert.equal(byId.get('vid')?.media?.seconds, 12)
	assert.equal(byId.get('aud')?.type, 'audio')
	assert.equal(byId.get('aud')?.media?.ptt, true)
	assert.deepEqual(
		store.list().map(status => status.id),
		['img', 'vid', 'aud'],
		'newest first'
	)
})

test('own and contact statuses are stored; listOwn filters to own', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()

	store.ingestMessages(
		[
			{
				key: {
					remoteJid: 'status@broadcast',
					fromMe: false,
					participant: '111@lid',
					id: 'mine'
				},
				message: { extendedTextMessage: { text: 'From my phone' } },
				messageTimestamp: now,
				statusKind: 'personal',
				pushName: 'Me'
			} as unknown as WAMessage,
			{
				key: {
					remoteJid: 'status@broadcast',
					fromMe: false,
					participant: '222@lid',
					id: 'theirs'
				},
				message: { extendedTextMessage: { text: 'From someone else' } },
				messageTimestamp: now - 1,
				statusKind: 'personal',
				pushName: 'Other Person'
			} as unknown as WAMessage
		],
		{ source: 'sync', selfJids: ['111@lid'] }
	)

	assert.deepEqual(store.list().map(status => status.id), ['mine', 'theirs'])
	assert.deepEqual(store.listOwn().map(status => status.id), ['mine'])
	const own = store.listOwn()[0]
	assert.equal(own?.fromMe, true)
	assert.equal(own?.sender, '111@lid')
	const other = store.list().find(status => status.id === 'theirs')
	assert.equal(other?.fromMe, false)
	assert.equal(other?.sender, '222@lid')
	assert.equal(other?.senderName, 'Other Person')
})

test('a status revoke removes the stored post and reactions are ignored', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()
	store.ingestMessage(textStatus('s1', now), { source: 'sync' })
	assert.equal(store.list().length, 1)

	store.ingestMessage(
		textStatus('revoke', now, {
			message: {
				protocolMessage: {
					type: proto.Message.ProtocolMessage.Type.REVOKE,
					key: { id: 's1' }
				}
			}
		}),
		{ source: 'sync' }
	)
	assert.equal(store.list().length, 0)

	store.ingestMessage(
		textStatus('react', now, {
			message: {
				reactionMessage: { text: '❤', key: { id: 's1' } }
			}
		}),
		{ source: 'sync' }
	)
	assert.equal(store.list().length, 0)
})

test('statuses older than 24 hours are dropped', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()
	store.ingestMessage(textStatus('old', now - STATUS_TTL_SECONDS - 10), { source: 'sync' })
	assert.equal(store.list().length, 0)

	store.ingestMessage(textStatus('fresh', now), { source: 'sync' })
	assert.equal(store.list().length, 1)
})

test('duplicate sync events update the same record without duplicating it', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()
	store.ingestMessage(textStatus('s1', now), { source: 'api' })
	store.ingestMessage(
		textStatus('s1', now, {
			message: { extendedTextMessage: { text: 'Updated text' } }
		}),
		{ source: 'sync' }
	)
	const listed = store.list()
	assert.equal(listed.length, 1)
	assert.equal(listed[0]?.text, 'Updated text')
	assert.equal(listed[0]?.source, 'api')
})

test('get and remove work by status id', async () => {
	const dir = await tempDir()
	const now = Math.floor(Date.now() / 1000)
	const store = new StatusStore(dir, logger)
	await store.load()
	store.ingestMessage(textStatus('s1', now), { source: 'api' })
	assert.equal(store.get('s1')?.id, 's1')
	assert.equal(store.remove('s1'), true)
	assert.equal(store.get('s1'), undefined)
	assert.equal(store.remove('s1'), false)
})
