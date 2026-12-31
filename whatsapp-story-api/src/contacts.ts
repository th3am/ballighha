import { promises as fs } from 'node:fs'
import path from 'node:path'
import type { Chat, Contact, LIDMapping, WAMessage } from 'baileys'
import type { Logger } from 'pino'
import type { AudienceContact } from './audience.js'
import { isCollectiveJid, isLidJid, isPnJid, normalizeJid, toUserJid } from './jid.js'

export interface ContactRecord extends AudienceContact {
	id: string
	lid?: string
	phoneNumber?: string
	name?: string
	notify?: string
	username?: string
	verifiedName?: string
	/** True when the contact is in the account's address book. */
	saved: boolean
	updatedAt: number
}

interface ContactBookFile {
	version: 1
	contacts: Record<string, ContactRecord>
	lidToPn: Record<string, string>
	pnToLid: Record<string, string>
}

const SAVE_DEBOUNCE_MS = 400

function emptyData(): ContactBookFile {
	return { version: 1, contacts: {}, lidToPn: {}, pnToLid: {} }
}

/**
 * Persistent contact book built only from Baileys events.
 *
 * Sources:
 * - contacts.upsert / contacts.update (app-state address book sync)
 * - messaging-history.set (history-sync contacts + lid/pn mappings)
 * - lid-mapping.update
 * - chats.upsert and messages.upsert (known 1:1 users, not saved contacts)
 */
export class ContactBook {
	private data: ContactBookFile = emptyData()
	private readonly byPn = new Map<string, string>()
	private readonly byLid = new Map<string, string>()
	private readonly selfJids = new Set<string>()
	private timer: NodeJS.Timeout | undefined
	private dirty = false
	private saving: Promise<void> = Promise.resolve()
	private readonly filePath: string

	constructor(
		private readonly dataDir: string,
		private readonly logger: Logger
	) {
		this.filePath = path.join(dataDir, 'contacts.json')
	}

	async load(): Promise<void> {
		try {
			const raw = await fs.readFile(this.filePath, 'utf8')
			const parsed = JSON.parse(raw) as Partial<ContactBookFile>
			this.data = {
				version: 1,
				contacts: parsed.contacts && typeof parsed.contacts === 'object' ? parsed.contacts : {},
				lidToPn:
					parsed.lidToPn && typeof parsed.lidToPn === 'object' ? parsed.lidToPn : {},
				pnToLid:
					parsed.pnToLid && typeof parsed.pnToLid === 'object' ? parsed.pnToLid : {}
			}
			const sanitized = this.sanitizeLoaded()
			this.rebuildIndexes()
			if (sanitized) this.changed()
			this.logger.info(
				{ contacts: Object.keys(this.data.contacts).length },
				'contact book loaded'
			)
		} catch (error) {
			const code = (error as NodeJS.ErrnoException).code
			if (code !== 'ENOENT') {
				this.logger.warn({ err: error }, 'contact book unreadable; starting empty')
			}
			this.data = emptyData()
		}
	}

	/** Drops placeholder/non-user JIDs that older runs may have persisted. */
	private sanitizeLoaded(): boolean {
		let changed = false
		for (const [key, record] of Object.entries(this.data.contacts)) {
			const id = toUserJid(record.id)
			const lid = toUserJid(record.lid)
			const phoneNumber = toUserJid(record.phoneNumber)
			if (!id && !lid && !phoneNumber) {
				delete this.data.contacts[key]
				changed = true
				continue
			}
			const nextId = id ?? lid ?? phoneNumber!
			if (record.id !== nextId) {
				record.id = nextId
				changed = true
			}
			if (record.lid !== lid) {
				record.lid = lid
				changed = true
			}
			if (record.phoneNumber !== phoneNumber) {
				record.phoneNumber = phoneNumber
				changed = true
			}
			if (!record.saved && this.computeSaved(record)) {
				record.saved = true
				changed = true
			}
		}
		for (const [pn, lid] of Object.entries(this.data.pnToLid)) {
			if (!toUserJid(pn) || !toUserJid(lid)) {
				delete this.data.pnToLid[pn]
				changed = true
			}
		}
		for (const [lid, pn] of Object.entries(this.data.lidToPn)) {
			if (!toUserJid(lid) || !toUserJid(pn)) {
				delete this.data.lidToPn[lid]
				changed = true
			}
		}
		return changed
	}

	setSelfJids(jids: Array<string | undefined>): void {
		this.selfJids.clear()
		for (const raw of jids) {
			const jid = toUserJid(raw)
			if (!jid) continue
			this.selfJids.add(jid)
			const mapped = isPnJid(jid)
				? this.data.pnToLid[jid]
				: this.data.lidToPn[jid]
			if (mapped) this.selfJids.add(mapped)
		}
	}

	private isSelf(...jids: Array<string | undefined>): boolean {
		return jids.some(jid => jid && this.selfJids.has(jid))
	}

	private rebuildIndexes(): void {
		this.byPn.clear()
		this.byLid.clear()
		for (const [key, record] of Object.entries(this.data.contacts)) {
			this.indexRecord(key, record)
		}
		for (const [pn, lid] of Object.entries(this.data.pnToLid)) {
			const key = this.byLid.get(lid) ?? this.byPn.get(pn)
			if (key && this.data.contacts[key]) {
				this.byPn.set(pn, key)
				this.byLid.set(lid, key)
			}
		}
	}

	private indexRecord(key: string, record: ContactRecord): void {
		const id = toUserJid(record.id)
		const pn = toUserJid(record.phoneNumber) ?? (isPnJid(id) ? id : undefined)
		const lid = toUserJid(record.lid) ?? (isLidJid(id) ? id : undefined)
		if (pn) {
			this.byPn.set(pn, key)
			const mappedLid = this.data.pnToLid[pn]
			if (mappedLid) this.byLid.set(mappedLid, key)
		}
		if (lid) {
			this.byLid.set(lid, key)
			const mappedPn = this.data.lidToPn[lid]
			if (mappedPn) this.byPn.set(mappedPn, key)
		}
	}

	private findKeyFor(jid: string | undefined): string | undefined {
		if (!jid) return undefined
		const direct = this.byPn.get(jid) ?? this.byLid.get(jid)
		if (direct) return direct
		const asPn = this.data.pnToLid[jid]
		if (asPn) {
			const key = this.byLid.get(asPn)
			if (key) return key
		}
		const asLid = this.data.lidToPn[jid]
		if (asLid) {
			const key = this.byPn.get(asLid)
			if (key) return key
		}
		return this.data.contacts[jid] ? jid : undefined
	}

	private computeSaved(record: Pick<ContactRecord, 'name'>): boolean {
		return Boolean(record.name?.trim())
	}

	private link(pnRaw: unknown, lidRaw: unknown): { pn: string; lid: string } | undefined {
		const pn = toUserJid(pnRaw)
		const lid = toUserJid(lidRaw)
		if (!pn || !lid || !isPnJid(pn) || !isLidJid(lid)) return undefined
		this.data.lidToPn[lid] = pn
		this.data.pnToLid[pn] = lid
		if (this.selfJids.has(pn)) this.selfJids.add(lid)
		if (this.selfJids.has(lid)) this.selfJids.add(pn)
		return { pn, lid }
	}

	/**
	 * Merge an address-book contact (or a partial update) into the book.
	 * `options.saved = true` is used for app-state ContactAction updates,
	 * which are the phone's address book (same rule as ZapFast).
	 */
	upsert(raw: Partial<Contact> & { id?: string }, options?: { saved?: boolean }): void {
		const rawId = toUserJid(raw.id)
		const rawLid = toUserJid(raw.lid)
		const rawPn = toUserJid(raw.phoneNumber)

		const directLid = rawLid ?? (isLidJid(rawId) ? rawId : undefined)
		const directPn = rawPn ?? (isPnJid(rawId) ? rawId : undefined)
		const id = rawId ?? directLid ?? directPn
		if (!id) return
		if (this.isSelf(id, directLid, directPn)) return

		const linked = this.link(directPn, directLid)
		if (linked) {
			const lidKey = this.byLid.get(linked.lid)
			const pnKey = this.byPn.get(linked.pn)
			if (lidKey && pnKey && lidKey !== pnKey) {
				this.mergeRecords(pnKey, lidKey)
			}
		}

		let key = this.findKeyFor(directLid) ?? this.findKeyFor(directPn) ?? this.findKeyFor(id)
		const now = Date.now()

		if (key && this.data.contacts[key]) {
			const record = this.data.contacts[key]!
			if (rawId !== undefined) record.id = rawId
			if (directLid) record.lid = directLid
			if (directPn) record.phoneNumber = directPn
			if (typeof raw.name === 'string') record.name = raw.name
			if (typeof raw.notify === 'string') record.notify = raw.notify
			if (typeof raw.username === 'string') record.username = raw.username
			if (typeof raw.verifiedName === 'string') record.verifiedName = raw.verifiedName
			if (options?.saved === true) record.saved = true
			else if (record.name?.trim()) record.saved = true
			record.updatedAt = now
			this.indexRecord(key, record)
		} else {
			key = directPn ?? directLid ?? id
			const record: ContactRecord = {
				id,
				...(directLid ? { lid: directLid } : {}),
				...(directPn ? { phoneNumber: directPn } : {}),
				...(typeof raw.name === 'string' ? { name: raw.name } : {}),
				...(typeof raw.notify === 'string' ? { notify: raw.notify } : {}),
				...(typeof raw.username === 'string' ? { username: raw.username } : {}),
				...(typeof raw.verifiedName === 'string' ? { verifiedName: raw.verifiedName } : {}),
				saved: options?.saved === true,
				updatedAt: now
			}
			if (record.name?.trim()) record.saved = true
			this.data.contacts[key] = record
			this.indexRecord(key, record)
		}

		this.changed()
	}

	private mergeRecords(primaryKey: string, secondaryKey: string): void {
		const primary = this.data.contacts[primaryKey]
		const secondary = this.data.contacts[secondaryKey]
		if (!primary || !secondary) return
		primary.id = primary.id || secondary.id
		primary.lid = primary.lid ?? secondary.lid
		primary.phoneNumber = primary.phoneNumber ?? secondary.phoneNumber
		primary.name = primary.name ?? secondary.name
		primary.notify = primary.notify ?? secondary.notify
		primary.username = primary.username ?? secondary.username
		primary.verifiedName = primary.verifiedName ?? secondary.verifiedName
		primary.saved = primary.saved || secondary.saved || this.computeSaved(primary)
		primary.updatedAt = Math.max(primary.updatedAt, secondary.updatedAt)
		delete this.data.contacts[secondaryKey]
		this.rebuildIndexes()
	}

	/** Absorb a lid-mapping.update / history-sync lid↔pn mapping. */
	applyLidMapping(mapping: LIDMapping): void {
		const linked = this.link(mapping.pn, mapping.lid)
		if (!linked) return
		const pnKey = this.byPn.get(linked.pn)
		const lidKey = this.byLid.get(linked.lid)
		if (pnKey && lidKey && pnKey !== lidKey) {
			this.mergeRecords(pnKey, lidKey)
		} else {
			for (const key of new Set([pnKey, lidKey])) {
				if (!key) continue
				const record = this.data.contacts[key]
				if (!record) continue
				if (isLidJid(linked.lid)) record.lid = linked.lid
				if (isPnJid(linked.pn)) record.phoneNumber = linked.pn
				this.indexRecord(key, record)
			}
		}
		this.changed()
	}

	/** Marks a 1:1 user as known without marking them saved. */
	ensureKnown(jidRaw: string | undefined, displayName?: string): void {
		const jid = toUserJid(jidRaw)
		if (!jid) return
		if (isCollectiveJid(jid) || this.isSelf(jid)) return
		const existing = this.findKeyFor(jid)
		if (existing) {
			const record = this.data.contacts[existing]
			if (record) {
				const mapped = isPnJid(jid)
					? this.data.pnToLid[jid]
					: this.data.lidToPn[jid]
				if (isPnJid(jid) && !record.phoneNumber) record.phoneNumber = jid
				if (isLidJid(jid) && !record.lid) record.lid = jid
				if (mapped && isLidJid(mapped) && !record.lid) record.lid = mapped
				if (mapped && isPnJid(mapped) && !record.phoneNumber) record.phoneNumber = mapped
				if (!record.notify && displayName) record.notify = displayName
				record.updatedAt = Date.now()
				this.indexRecord(existing, record)
				this.changed()
			}
			return
		}
		const lid = isLidJid(jid) ? jid : undefined
		const pn = isPnJid(jid) ? jid : undefined
		const key = pn ?? lid ?? jid
		const record: ContactRecord = {
			id: jid,
			...(lid ? { lid } : {}),
			...(pn ? { phoneNumber: pn } : {}),
			...(displayName ? { notify: displayName } : {}),
			saved: false,
			updatedAt: Date.now()
		}
		this.data.contacts[key] = record
		this.indexRecord(key, record)
		this.changed()
	}

	/** Absorb chat list entries as known 1:1 users. */
	ingestChats(chats: Chat[]): void {
		for (const chat of chats) {
			const jid = toUserJid(chat.id)
			if (!jid || isCollectiveJid(jid)) continue
			if (chat.name) this.ensureKnown(jid, chat.name)
			else this.ensureKnown(jid)
		}
	}

	/** Absorb history-sync contacts and their LID/PN mappings. */
	ingestHistory(data: {
		contacts?: Contact[]
		lidPnMappings?: LIDMapping[]
	}): void {
		for (const mapping of data.lidPnMappings ?? []) this.applyLidMapping(mapping)
		for (const contact of data.contacts ?? []) this.upsert(contact)
	}

	ingestMessages(messages: WAMessage[]): void {
		for (const message of messages) {
			const key = message.key
			if (!key) continue

			const remote = toUserJid(key.remoteJid)
			const remoteAlt = toUserJid(key.remoteJidAlt)
			if (remote && remoteAlt && isPnJid(remote) !== isPnJid(remoteAlt)) {
				const pn = isPnJid(remote) ? remote : remoteAlt
				const lid = isLidJid(remote) ? remote : remoteAlt
				this.applyLidMapping({ pn, lid })
			}

			const participant = toUserJid(key.participant)
			const participantAlt = toUserJid(key.participantAlt)
			if (participant && participantAlt && isPnJid(participant) !== isPnJid(participantAlt)) {
				const pn = isPnJid(participant) ? participant : participantAlt
				const lid = isLidJid(participant) ? participant : participantAlt
				this.applyLidMapping({ pn, lid })
			}

			if (remote && !isCollectiveJid(remote)) {
				this.ensureKnown(remote, message.pushName ?? undefined)
				if (remoteAlt && !isCollectiveJid(remoteAlt)) {
					this.ensureKnown(remoteAlt, message.pushName ?? undefined)
				}
			} else if (participant) {
				this.ensureKnown(participant, message.pushName ?? undefined)
				if (participantAlt) this.ensureKnown(participantAlt, message.pushName ?? undefined)
			}
		}
	}

	all(): ContactRecord[] {
		return Object.values(this.data.contacts).sort((a, b) => {
			const left = (a.name ?? a.notify ?? a.id).toLowerCase()
			const right = (b.name ?? b.notify ?? b.id).toLowerCase()
			return left.localeCompare(right)
		})
	}

	saved(): ContactRecord[] {
		return this.all().filter(contact => contact.saved)
	}

	mappings(): { lidToPn: Record<string, string>; pnToLid: Record<string, string> } {
		return {
			lidToPn: { ...this.data.lidToPn },
			pnToLid: { ...this.data.pnToLid }
		}
	}

	counts(): { total: number; saved: number } {
		const contacts = Object.values(this.data.contacts)
		return {
			total: contacts.length,
			saved: contacts.filter(contact => contact.saved).length
		}
	}

	private changed(): void {
		this.dirty = true
		if (this.timer) return
		this.timer = setTimeout(() => {
			this.timer = undefined
			void this.persist()
		}, SAVE_DEBOUNCE_MS)
		this.timer.unref?.()
	}

	private persist(): Promise<void> {
		if (!this.dirty) return this.saving
		this.dirty = false
		const snapshot = JSON.stringify(this.data)
		this.saving = this.saving
			.then(async () => {
				await fs.mkdir(this.dataDir, { recursive: true })
				const tmp = `${this.filePath}.${process.pid}.tmp`
				await fs.writeFile(tmp, snapshot, 'utf8')
				await fs.rename(tmp, this.filePath)
			})
			.catch(error => {
				this.dirty = true
				this.logger.warn({ err: error }, 'failed to save contact book')
			})
		return this.saving
	}

	async flush(): Promise<void> {
		if (this.timer) {
			clearTimeout(this.timer)
			this.timer = undefined
		}
		await this.persist()
	}
}
