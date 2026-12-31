import {
	STORIES_JID,
	type AnyRegularMessageContent,
	type WASocket,
	type WAMessage
} from 'baileys'
import type { Logger } from 'pino'
import {
	resolveAudience,
	type AudienceContact,
	type AudienceModeOption,
	type AudienceResolution,
	type StatusPrivacyActionShape
} from './audience.js'
import type { ContactBook } from './contacts.js'
import { ApiError, badRequest, notConnected } from './errors.js'
import { isAnyUserJid, isLidJid, isPnJid, toUserJid } from './jid.js'

export type StatusAudienceRequest = AudienceModeOption | 'manual'

export interface StatusPrivacyState {
	action?: StatusPrivacyActionShape
	settings?: Record<string, string>
}

export interface StatusSendOptions {
	backgroundColor?: string
	font?: number
	statusMentions?: string[]
}

export interface PublishStatusParams {
	sock: WASocket
	contactBook: ContactBook
	privacy: StatusPrivacyState
	audienceMode: StatusAudienceRequest
	manualRecipients?: string[]
	content: AnyRegularMessageContent
	options?: StatusSendOptions
	mediaUploadTimeoutMs?: number
	logger?: Logger
	/** Called with the full WAMessage after publish, for retry/cache bookkeeping. */
	onSent?: (message: WAMessage) => void
}

export interface PublishStatusResult {
	messageId: string
	key: WAMessage['key']
	audience: Omit<AudienceResolution, 'recipients'> & {
		recipientCount: number
		recipients: string[]
	}
	statusJidList: string[]
}

const LID_LOOKUP_CHUNK = 200

/**
 * Converts recipient JIDs to the addressing form the account expects.
 *
 * Mirrors WhiskeySockets/Baileys PR #2841 (status recipients must be LID on
 * LID-migrated accounts, otherwise the server acks the stanza with error 479
 * and the Status never appears). Legacy PN-only accounts keep PN recipients.
 * The sender's own LID is appended so linked devices receive the Status.
 */
export async function resolveStatusJidList(
	sock: WASocket,
	candidates: string[],
	localPnToLid: Record<string, string> = {}
): Promise<string[]> {
	const normalized: string[] = []
	for (const candidate of candidates) {
		const jid = toUserJid(candidate)
		if (jid) normalized.push(jid)
	}
	const unique = [...new Set(normalized)]
	if (!unique.length) {
		throw badRequest('no_audience', 'No contacts to share the Status with.')
	}

	const meLid = toUserJid(sock.user?.lid)
	if (!meLid) {
		// Legacy PN-only account: send the PN JIDs unchanged.
		return unique
	}

	const recipients = new Set<string>(unique)
	recipients.add(meLid)

	const lidByPn = new Map<string, string>()
	for (const [pnRaw, lidRaw] of Object.entries(localPnToLid)) {
		const pn = toUserJid(pnRaw)
		const lid = toUserJid(lidRaw)
		if (pn && lid && isPnJid(pn) && isLidJid(lid)) lidByPn.set(pn, lid)
	}
	const mePn = toUserJid(sock.user?.id)
	if (mePn && isPnJid(mePn)) lidByPn.set(mePn, meLid)

	const needLookup = [...recipients].filter(
		jid => isPnJid(jid) && !lidByPn.has(jid)
	)
	for (let index = 0; index < needLookup.length; index += LID_LOOKUP_CHUNK) {
		const chunk = needLookup.slice(index, index + LID_LOOKUP_CHUNK)
		let mappings: Awaited<
			ReturnType<WASocket['signalRepository']['lidMapping']['getLIDsForPNs']>
		> = null
		try {
			mappings = await sock.signalRepository.lidMapping.getLIDsForPNs(chunk)
		} catch {
			mappings = null
		}
		for (const mapping of mappings ?? []) {
			const pn = toUserJid(mapping.pn)
			const lid = toUserJid(mapping.lid)
			if (pn && lid) lidByPn.set(pn, lid)
		}
	}

	const resolved: string[] = []
	const unresolved: string[] = []
	for (const jid of recipients) {
		if (isLidJid(jid)) {
			resolved.push(jid)
			continue
		}
		if (isPnJid(jid)) {
			const lid = lidByPn.get(jid)
			if (lid) resolved.push(lid)
			else unresolved.push(jid)
			continue
		}
		unresolved.push(jid)
	}

	if (unresolved.length) {
		unresolved.sort()
		throw new ApiError(
			400,
			'unresolved_status_recipients',
			`Could not resolve LID for status recipient(s): ${unresolved.join(', ')}`,
			{ unresolved }
		)
	}
	return [...new Set(resolved)]
}

/** Auto-generates the audience and publishes one Status (Story). */
export async function publishStatus(params: PublishStatusParams): Promise<PublishStatusResult> {
	const { sock, contactBook, privacy, audienceMode } = params
	if (!sock.user?.id) {
		throw notConnected()
	}

	contactBook.setSelfJids([sock.user.id, sock.user.lid])

	const contacts: AudienceContact[] = contactBook.all()
	const mappings = contactBook.mappings()
	const audience = resolveAudience({
		mode: audienceMode,
		manualRecipients: params.manualRecipients,
		context: {
			contacts,
			privacyAction: privacy.action,
			privacySettings: privacy.settings,
			selfJids: [sock.user.id, sock.user.lid].filter(Boolean) as string[],
			lidToPn: mappings.lidToPn,
			pnToLid: mappings.pnToLid
		}
	})

	const statusJidList = await resolveStatusJidList(
		sock,
		audience.recipients,
		mappings.pnToLid
	)

	const mentions = params.options?.statusMentions
	if (mentions && mentions.length) {
		const invalid = mentions.filter(jid => {
			const normalized = toUserJid(jid)
			return !normalized && !/^[^@]+@g\.us$/.test(jid)
		})
		if (invalid.length) {
			throw badRequest(
				'invalid_status_mentions',
				`statusMentions must be user or group JIDs: ${invalid.join(', ')}`
			)
		}
	}

	const sendOptions: Parameters<WASocket['sendMessage']>[2] = {
		broadcast: true,
		statusJidList,
		statusSetting: audience.statusSetting,
		...(mentions && mentions.length ? { statusMentions: mentions } : {}),
		...(params.options?.backgroundColor
			? { backgroundColor: params.options.backgroundColor }
			: {}),
		...(params.options?.font !== undefined ? { font: params.options.font } : {}),
		...(params.mediaUploadTimeoutMs
			? { mediaUploadTimeoutMs: params.mediaUploadTimeoutMs }
			: {})
	}

	const sent = await sock.sendMessage(STORIES_JID, params.content, sendOptions)
	if (!sent?.key?.id) {
		throw new ApiError(502, 'status_send_failed', 'Baileys returned no message key for the Status.')
	}

	params.logger?.info(
		{
			messageId: sent.key.id,
			recipients: statusJidList.length,
			audienceMode: audience.requestedMode,
			source: audience.source,
			statusSetting: audience.statusSetting
		},
		'status published'
	)
	params.onSent?.(sent)

	return {
		messageId: sent.key.id,
		key: sent.key,
		audience: {
			requestedMode: audience.requestedMode,
			source: audience.source,
			...(audience.privacyMode ? { privacyMode: audience.privacyMode } : {}),
			statusSetting: audience.statusSetting,
			totalContacts: audience.totalContacts,
			totalSaved: audience.totalSaved,
			recipientCount: statusJidList.length,
			recipients: statusJidList
		},
		statusJidList
	}
}

export { isAnyUserJid }
