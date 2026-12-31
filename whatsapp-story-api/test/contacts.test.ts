import assert from 'node:assert/strict'
import { promises as fs } from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import { test } from 'node:test'
import pino from 'pino'
import { ContactBook } from '../src/contacts.js'

const logger = pino({ level: 'silent' })

async function tempDir(): Promise<string> {
	return await fs.mkdtemp(path.join(os.tmpdir(), 'story-api-contacts-'))
}

test('upsert marks a contact saved only when a saved name exists', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()

	book.upsert({ id: '15550000001@s.whatsapp.net', name: 'Alice' })
	book.ensureKnown('15550000002@s.whatsapp.net', 'Bob push name')
	const saved = book.saved()
	assert.equal(saved.length, 1)
	assert.equal(saved[0]?.name, 'Alice')
	assert.equal(book.counts().total, 2)
	await book.flush()
})

test('an LID mapping merges two records into one saved contact', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()

	book.upsert({ id: '15550000002@s.whatsapp.net', name: 'Bob' })
	book.applyLidMapping({
		pn: '15550000002@s.whatsapp.net',
		lid: '111@lid'
	})
	book.upsert({ id: '111@lid', notify: 'Bob push name', phoneNumber: '15550000002@s.whatsapp.net' })

	const all = book.all()
	assert.equal(all.length, 1)
	assert.equal(all[0]?.name, 'Bob')
	assert.equal(all[0]?.phoneNumber, '15550000002@s.whatsapp.net')
	assert.equal(all[0]?.lid, '111@lid')
	assert.equal(all[0]?.saved, true)
	await book.flush()
})

test('the contact book survives a restart with mappings intact', async () => {
	const dir = await tempDir()
	const first = new ContactBook(dir, logger)
	await first.load()
	first.upsert({
		id: '111@lid',
		lid: '111@lid',
		phoneNumber: '15550000002@s.whatsapp.net',
		name: 'Bob'
	})
	first.ensureKnown('15550000003@s.whatsapp.net', 'Carol')
	await first.flush()

	const second = new ContactBook(dir, logger)
	await second.load()
	assert.equal(second.counts().total, 2)
	assert.equal(second.counts().saved, 1)
	const mappings = second.mappings()
	assert.equal(
		mappings.pnToLid['15550000002@s.whatsapp.net'],
		'111@lid'
	)
	assert.equal(mappings.lidToPn['111@lid'], '15550000002@s.whatsapp.net')
})

test('history sync contacts and messages create known contacts', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()
	book.setSelfJids(['15550000009@s.whatsapp.net'])

	book.ingestHistory({
		contacts: [{ id: '15550000001@s.whatsapp.net', name: 'Alice' }],
		lidPnMappings: [{ pn: '15550000002@s.whatsapp.net', lid: '222@lid' }]
	})
	book.ingestMessages([
		{
			key: {
				remoteJid: '222@lid',
				remoteJidAlt: '15550000002@s.whatsapp.net',
				fromMe: false,
				id: 'm1'
			},
			pushName: 'Bob push name'
		} as never
	])

	assert.equal(book.counts().saved, 1)
	const bob = book.all().find(contact => contact.lid === '222@lid')
	assert.ok(bob, 'Bob should be in the book')
	assert.equal(bob?.phoneNumber, '15550000002@s.whatsapp.net')
	await book.flush()
})

test('the 0@s.whatsapp.net placeholder is never stored and is pruned on load', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()
	book.upsert({ id: '0@s.whatsapp.net', name: 'WhatsApp Business' })
	book.ensureKnown('0@s.whatsapp.net', 'WhatsApp Business')
	assert.equal(book.counts().total, 0)
	await book.flush()

	const legacy = {
		version: 1,
		contacts: {
			'0@s.whatsapp.net': {
				id: '0@s.whatsapp.net',
				phoneNumber: '0@s.whatsapp.net',
				name: 'WhatsApp Business',
				notify: 'WhatsApp Business',
				saved: true,
				updatedAt: 1
			},
			'15550000001@s.whatsapp.net': {
				id: '15550000001@s.whatsapp.net',
				name: 'Alice',
				saved: true,
				updatedAt: 1
			}
		},
		lidToPn: { '0@s.whatsapp.net': '0@s.whatsapp.net' },
		pnToLid: { '0@s.whatsapp.net': '0@s.whatsapp.net' }
	}
	await fs.writeFile(path.join(dir, 'contacts.json'), JSON.stringify(legacy), 'utf8')
	const cleaned = new ContactBook(dir, logger)
	await cleaned.load()
	assert.equal(cleaned.counts().total, 1)
	assert.equal(cleaned.all()[0]?.name, 'Alice')
	assert.deepEqual(cleaned.mappings(), { lidToPn: {}, pnToLid: {} })
	await cleaned.flush()
	const persisted = JSON.parse(
		await fs.readFile(path.join(dir, 'contacts.json'), 'utf8')
	) as { contacts: Record<string, unknown> }
	assert.ok(!('0@s.whatsapp.net' in persisted.contacts))
})

test('a contact whose saved name matches its username is still saved', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()
	book.upsert({
		id: '15550000004@s.whatsapp.net',
		name: 'carol_user',
		username: 'carol_user'
	})
	assert.equal(book.counts().total, 1)
	assert.equal(book.counts().saved, 1)
	await book.flush()
})

test('an app-state contact upsert is saved even without a name, and old data migrates', async () => {
	const dir = await tempDir()
	const legacy = {
		version: 1,
		contacts: {
			'15550000004@s.whatsapp.net': {
				id: '15550000004@s.whatsapp.net',
				name: 'carol_user',
				username: 'carol_user',
				saved: false,
				updatedAt: 1
			}
		},
		lidToPn: {},
		pnToLid: {}
	}
	await fs.writeFile(path.join(dir, 'contacts.json'), JSON.stringify(legacy), 'utf8')
	const book = new ContactBook(dir, logger)
	await book.load()
	assert.equal(book.counts().saved, 1, 'name-bearing legacy saved flag is repaired')
	book.upsert({ id: '15550000005@s.whatsapp.net', notify: 'push only' }, { saved: true })
	assert.equal(book.counts().saved, 2)
	await book.flush()
})

test('self JIDs are never stored as contacts', async () => {
	const dir = await tempDir()
	const book = new ContactBook(dir, logger)
	await book.load()
	book.setSelfJids(['15550000009@s.whatsapp.net', '999@lid'])
	book.upsert({ id: '999@lid', name: 'Me' })
	book.ensureKnown('15550000009@s.whatsapp.net', 'Me')
	book.applyLidMapping({ pn: '15550000009@s.whatsapp.net', lid: '999@lid' })
	book.upsert({ id: '999@lid', name: 'Me', lid: '999@lid' })
	assert.equal(book.counts().total, 0)
	await book.flush()
})
