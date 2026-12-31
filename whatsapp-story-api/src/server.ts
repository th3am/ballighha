import { promises as fs } from 'node:fs'
import { createRequire } from 'node:module'
import path from 'node:path'
import type { AnyRegularMessageContent, WAMediaUpload } from 'baileys'
import express, { type NextFunction, type Request, type Response } from 'express'
import type { Logger } from 'pino'
import QRCode from 'qrcode'
import { z } from 'zod'
import type { AudienceModeOption } from './audience.js'
import type { WhatsAppClient } from './client.js'
import type { AppConfig } from './config.js'
import { ApiError, badRequest } from './errors.js'
import { prepareImageForStatus } from './media.js'
import { openApiDocument, swaggerUiHtml } from './openapi.js'
import { SessionManager, type SessionSummary } from './sessions.js'
import type { StatusAudienceRequest, StatusSendOptions } from './status.js'

const require = createRequire(import.meta.url)

type Handler = (req: Request, res: Response, next: NextFunction) => Promise<void> | void

function asyncHandler(fn: Handler) {
	return (req: Request, res: Response, next: NextFunction): void => {
		Promise.resolve(fn(req, res, next)).catch(next)
	}
}

const audienceField = z.enum(['privacy', 'contacts', 'all-known']).optional()
const recipientsField = z.array(z.string().min(1)).min(1).max(100_000).optional()
const mentionsField = z.array(z.string().min(1)).max(5).optional()
const backgroundColorField = z
	.string()
	.regex(/^#[0-9a-fA-F]{6}$/, 'backgroundColor must be a #RRGGBB hex colour')
	.optional()
const fontField = z.number().int().min(0).max(5).optional()
const mimetypeField = z.string().min(1).max(200).optional()
const defaultAudioBackgroundColor = '#1B4332'

const mediaSourceSchema = z.union([
	z.object({ url: z.string().url() }).strict(),
	z.object({ base64: z.string().min(1) }).strict(),
	z.object({ path: z.string().min(1) }).strict()
])
type MediaSource = z.infer<typeof mediaSourceSchema>

const commonPublishFields = {
	audience: audienceField,
	recipients: recipientsField,
	statusMentions: mentionsField,
	backgroundColor: backgroundColorField,
	font: fontField
}

const textStatusSchema = z
	.object({
		text: z.string().min(1).max(700),
		...commonPublishFields
	})
	.strict()

const imageStatusSchema = z
	.object({
		image: mediaSourceSchema,
		caption: z.string().min(1).max(1024).optional(),
		mimetype: mimetypeField,
		...commonPublishFields
	})
	.strict()

const videoStatusSchema = z
	.object({
		video: mediaSourceSchema,
		caption: z.string().min(1).max(1024).optional(),
		mimetype: mimetypeField,
		...commonPublishFields
	})
	.strict()

const audioStatusSchema = z
	.object({
		audio: mediaSourceSchema,
		ptt: z.literal(true).optional(),
		seconds: z.number().int().positive().optional(),
		mimetype: mimetypeField,
		...commonPublishFields
	})
	.strict()

const voiceStatusSchema = z
	.object({
		audio: mediaSourceSchema,
		seconds: z.number().int().positive().optional(),
		mimetype: mimetypeField,
		...commonPublishFields
	})
	.strict()

const pairSchema = z
	.object({
		phoneNumber: z.string().min(7).max(30)
	})
	.strict()

const createSessionSchema = z
	.object({
		id: z.string().min(1).max(40).optional()
	})
	.strict()

function parseBody<T extends z.ZodTypeAny>(schema: T, req: Request): z.infer<T> {
	const result = schema.safeParse(req.body ?? {})
	if (!result.success) {
		throw new ApiError(
			400,
			'invalid_request',
			'Request body failed validation.',
			result.error.issues.map(issue => ({
				path: issue.path.join('.'),
				message: issue.message
			}))
		)
	}
	return result.data
}

async function materializeMedia(source: MediaSource, config: AppConfig): Promise<WAMediaUpload> {
	if ('url' in source) {
		return { url: source.url }
	}
	if ('base64' in source) {
		const raw = source.base64.replace(/^data:[^;,]+;base64,/, '')
		const buffer = Buffer.from(raw, 'base64')
		if (!buffer.length) {
			throw badRequest('invalid_media', 'base64 media decoded to zero bytes.')
		}
		if (buffer.length > config.maxMediaBytes) {
			throw badRequest('media_too_large', `Media exceeds ${config.maxMediaBytes} bytes.`)
		}
		return buffer
	}
	const filePath = path.resolve(source.path)
	let stat
	try {
		stat = await fs.stat(filePath)
	} catch {
		throw badRequest('media_not_found', `No media file at ${filePath}.`)
	}
	if (!stat.isFile()) {
		throw badRequest('media_not_found', `Not a regular file: ${filePath}.`)
	}
	if (stat.size > config.maxMediaBytes) {
		throw badRequest('media_too_large', `Media exceeds ${config.maxMediaBytes} bytes.`)
	}
	return await fs.readFile(filePath)
}

function extractPublishFields(
	body: {
		audience?: AudienceModeOption
		recipients?: string[]
		statusMentions?: string[]
		backgroundColor?: string
		font?: number
	},
	defaultAudience: AudienceModeOption
): {
	audienceMode: StatusAudienceRequest
	manualRecipients?: string[]
	options: StatusSendOptions
} {
	const manualRecipients = body.recipients?.length ? body.recipients : undefined
	return {
		audienceMode: manualRecipients ? 'manual' : body.audience ?? defaultAudience,
		manualRecipients,
		options: {
			...(body.statusMentions?.length ? { statusMentions: body.statusMentions } : {}),
			...(body.backgroundColor ? { backgroundColor: body.backgroundColor } : {}),
			...(body.font !== undefined ? { font: body.font } : {})
		}
	}
}

interface OperationPaths {
	state: string
	info: string
	statuses: string
	statusesAll: string
	statusDelete: string
	qr: string
	qrImage: string
	pair: string
	connect: string
	logout: string
	privacy: string
	privacyRefresh: string
	contacts: string
	contactsResync: string
	audience: string
	text: string
	image: string
	video: string
	audio: string
	voice: string
}

// Every operation is session-scoped and mounted under /api/sessions/:sessionId.
const sessionPaths: OperationPaths = {
	state: '/',
	info: '/info',
	statuses: '/statuses',
	statusesAll: '/statuses/all',
	statusDelete: '/statuses/:statusId',
	qr: '/qr',
	qrImage: '/qr/image',
	pair: '/pair',
	connect: '/connect',
	logout: '/logout',
	privacy: '/privacy',
	privacyRefresh: '/privacy/refresh',
	contacts: '/contacts',
	contactsResync: '/contacts/resync',
	audience: '/status/audience',
	text: '/status/text',
	image: '/status/image',
	video: '/status/video',
	audio: '/status/audio',
	voice: '/status/voice'
}

type RouteRegistrar = express.Router

function registerOperations(
	router: RouteRegistrar,
	getClient: (req: Request) => WhatsAppClient,
	paths: OperationPaths,
	config: AppConfig
): void {
	router.get(
		paths.state,
		asyncHandler((req, res) => {
			res.json(getClient(req).getState())
		})
	)

	router.get(
		paths.info,
		asyncHandler(async (req, res) => {
			const profile = await getClient(req).getProfileInfo()
			res.json({
				session: req.params.sessionId as string,
				...profile
			})
		})
	)

	router.get(
		paths.statuses,
		asyncHandler((req, res) => {
			const statuses = getClient(req).listOwnStatuses()
			res.json({
				session: req.params.sessionId as string,
				count: statuses.length,
				statuses
			})
		})
	)

	router.get(
		paths.statusesAll,
		asyncHandler((req, res) => {
			const statuses = getClient(req).listAllStatuses()
			res.json({
				session: req.params.sessionId as string,
				count: statuses.length,
				statuses
			})
		})
	)

	router.delete(
		paths.statusDelete,
		asyncHandler(async (req, res) => {
			const result = await getClient(req).deleteOwnStatus(req.params.statusId as string)
			res.json({ ok: true, ...result })
		})
	)

	router.get(
		paths.qr,
		asyncHandler(async (req, res) => {
			const qr = getClient(req).qr
			res.json({
				qr: qr ?? null,
				qrDataUrl: qr ? await QRCode.toDataURL(qr, { width: 360, margin: 2 }) : null,
				pairingCode: getClient(req).pairingCode ?? null
			})
		})
	)

	router.get(
		paths.qrImage,
		asyncHandler(async (req, res) => {
			const qr = getClient(req).qr
			if (!qr) {
				throw new ApiError(
					409,
					'qr_unavailable',
					'No QR code is active. Call the connect endpoint for this session and poll its qr endpoint until a code appears.'
				)
			}
			const png = await QRCode.toBuffer(qr, {
				type: 'png',
				width: 360,
				margin: 2,
				errorCorrectionLevel: 'M'
			})
			res.type('png').send(png)
		})
	)

	router.post(
		paths.pair,
		asyncHandler(async (req, res) => {
			const body = parseBody(pairSchema, req)
			const code = await getClient(req).requestPairingCode(body.phoneNumber)
			res.json({ code })
		})
	)

	router.post(
		paths.connect,
		asyncHandler(async (req, res) => {
			const client = getClient(req)
			await client.reconnectFresh()
			res.status(202).json({ ok: true, state: client.getState() })
		})
	)

	router.post(
		paths.logout,
		asyncHandler(async (req, res) => {
			await getClient(req).logout()
			res.json({ ok: true })
		})
	)

	router.get(
		paths.privacy,
		asyncHandler((req, res) => {
			res.json(getClient(req).getPrivacySnapshot())
		})
	)

	router.post(
		paths.privacyRefresh,
		asyncHandler(async (req, res) => {
			const client = getClient(req)
			const settings = await client.refreshPrivacySettings(true)
			res.json({ settings, ...client.getPrivacySnapshot() })
		})
	)

	router.get(
		paths.contacts,
		asyncHandler((req, res) => {
			const client = getClient(req)
			const savedParam = String(req.query.saved ?? '').toLowerCase()
			const savedOnly = savedParam === 'true' || savedParam === '1'
			const contacts = savedOnly ? client.contactBook.saved() : client.contactBook.all()
			res.json({
				...client.contactBook.counts(),
				contacts
			})
		})
	)

	router.post(
		paths.contactsResync,
		asyncHandler(async (req, res) => {
			const client = getClient(req)
			await client.resyncContactsAndPrivacy()
			res.json({
				ok: true,
				contacts: client.contactBook.counts(),
				privacy: client.getPrivacySnapshot()
			})
		})
	)

	router.get(
		paths.audience,
		asyncHandler((req, res) => {
			const client = getClient(req)
			const modeParam = req.query.mode
			const recipientsParam = req.query.recipients
			let mode: AudienceModeOption | 'manual' = config.defaultAudience
			let manualRecipients: string[] | undefined
			if (typeof recipientsParam === 'string' && recipientsParam.trim()) {
				mode = 'manual'
				manualRecipients = recipientsParam
					.split(',')
					.map(value => value.trim())
					.filter(Boolean)
			} else if (typeof modeParam === 'string' && modeParam.trim()) {
				const requested = modeParam.trim()
				if (requested === 'privacy' || requested === 'contacts' || requested === 'all-known') {
					mode = requested
				} else if (requested === 'manual') {
					throw badRequest(
						'invalid_audience_mode',
						'Use ?recipients=jid1,jid2 for a manual audience.'
					)
				} else {
					throw badRequest(
						'invalid_audience_mode',
						'audience must be one of: privacy, contacts, all-known'
					)
				}
			}
			res.json(client.previewAudience(mode, manualRecipients))
		})
	)

	router.post(
		paths.text,
		asyncHandler(async (req, res) => {
			const body = parseBody(textStatusSchema, req)
			const fields = extractPublishFields(body, config.defaultAudience)
			const result = await getClient(req).publishStatus({
				audienceMode: fields.audienceMode,
				manualRecipients: fields.manualRecipients,
				content: { text: body.text },
				options: fields.options
			})
			res.status(201).json(result)
		})
	)

	router.post(
		paths.image,
		asyncHandler(async (req, res) => {
			const body = parseBody(imageStatusSchema, req)
			const upload = await materializeMedia(body.image, config)
			const prepared = await prepareImageForStatus(upload, config)
			const fields = extractPublishFields(body, config.defaultAudience)
			const content: AnyRegularMessageContent = {
				image: prepared.image,
				jpegThumbnail: prepared.jpegThumbnail,
				...(prepared.width ? { width: prepared.width } : {}),
				...(prepared.height ? { height: prepared.height } : {}),
				...(body.mimetype ?? prepared.mimetype
					? { mimetype: body.mimetype ?? prepared.mimetype }
					: {}),
				...(body.caption ? { caption: body.caption } : {})
			}
			const result = await getClient(req).publishStatus({
				audienceMode: fields.audienceMode,
				manualRecipients: fields.manualRecipients,
				content,
				options: fields.options
			})
			res.status(201).json(result)
		})
	)

	router.post(
		paths.video,
		asyncHandler(async (req, res) => {
			const body = parseBody(videoStatusSchema, req)
			const upload = await materializeMedia(body.video, config)
			const fields = extractPublishFields(body, config.defaultAudience)
			const content: AnyRegularMessageContent = {
				video: upload,
				...(body.caption ? { caption: body.caption } : {}),
				...(body.mimetype ? { mimetype: body.mimetype } : {})
			}
			const result = await getClient(req).publishStatus({
				audienceMode: fields.audienceMode,
				manualRecipients: fields.manualRecipients,
				content,
				options: fields.options
			})
			res.status(201).json(result)
		})
	)

	router.post(
		paths.audio,
		asyncHandler(async (req, res) => {
			const body = parseBody(audioStatusSchema, req)
			const upload = await materializeMedia(body.audio, config)
			const fields = extractPublishFields(body, config.defaultAudience)
			fields.options.backgroundColor ??= defaultAudioBackgroundColor
			const content: AnyRegularMessageContent = {
				audio: upload,
				ptt: body.ptt ?? true,
				...(body.seconds ? { seconds: body.seconds } : {}),
				...(body.mimetype ? { mimetype: body.mimetype } : {})
			}
			const result = await getClient(req).publishStatus({
				audienceMode: fields.audienceMode,
				manualRecipients: fields.manualRecipients,
				content,
				options: fields.options
			})
			res.status(201).json(result)
		})
	)

	router.post(
		paths.voice,
		asyncHandler(async (req, res) => {
			const body = parseBody(voiceStatusSchema, req)
			const upload = await materializeMedia(body.audio, config)
			const fields = extractPublishFields(body, config.defaultAudience)
			fields.options.backgroundColor ??= defaultAudioBackgroundColor
			const content: AnyRegularMessageContent = {
				audio: upload,
				ptt: true,
				...(body.seconds ? { seconds: body.seconds } : {}),
				...(body.mimetype ? { mimetype: body.mimetype } : {})
			}
			const result = await getClient(req).publishStatus({
				audienceMode: fields.audienceMode,
				manualRecipients: fields.manualRecipients,
				content,
				options: fields.options
			})
			res.status(201).json(result)
		})
	)
}

export function createApp(
	manager: SessionManager,
	config: AppConfig,
	logger: Logger
): express.Express {
	const app = express()
	app.disable('x-powered-by')
	app.use(express.json({ limit: config.jsonLimit }))

	app.get('/health', (_req, res) => {
		res.json({
			ok: true,
			connection: manager.getDefault().connection,
			sessions: manager.size(),
			time: new Date().toISOString()
		})
	})

	// ---- Swagger UI / OpenAPI ---------------------------------------------
	const swaggerDistDir = path.dirname(require.resolve('swagger-ui-dist/package.json'))
	app.use('/docs-assets', express.static(swaggerDistDir))
	app.get('/openapi.json', (_req, res) => {
		res.json(openApiDocument)
	})
	app.get('/docs', (_req, res) => {
		res.type('html').send(swaggerUiHtml())
	})

	app.use('/api', (req, res, next) => {
		if (!config.apiKey) return next()
		const bearer = req.header('authorization')
		const token = bearer?.toLowerCase().startsWith('bearer ')
			? bearer.slice(7).trim()
			: undefined
		const supplied = req.header('x-api-key') ?? token
		if (supplied !== config.apiKey) {
			res.status(401).json({
				error: { code: 'unauthorized', message: 'Missing or invalid API key.' }
			})
			return
		}
		next()
	})

	// ---- session management ------------------------------------------------
	app.get(
		'/api/sessions',
		asyncHandler((_req, res) => {
			const sessions = manager.list()
			res.json({ count: sessions.length, sessions })
		})
	)

	app.post(
		'/api/sessions',
		asyncHandler(async (req, res) => {
			const body = parseBody(createSessionSchema, req)
			const session: SessionSummary = await manager.createSession(body.id)
			res.status(201).json({ session })
		})
	)

	app.delete(
		'/api/sessions/:sessionId',
		asyncHandler(async (req, res) => {
			const sessionId = req.params.sessionId as string
			await manager.removeSession(sessionId)
			res.json({ ok: true, id: sessionId })
		})
	)

	// ---- per-session routes -------------------------------------------------
	const sessionRouter = express.Router({ mergeParams: true })
	registerOperations(
		sessionRouter,
		req => manager.get(req.params.sessionId as string),
		sessionPaths,
		config
	)
	app.use('/api/sessions/:sessionId', sessionRouter)

	app.use((req, res) => {
		res.status(404).json({
			error: { code: 'not_found', message: `No route for ${req.method} ${req.path}` }
		})
	})

	app.use((error: unknown, _req: Request, res: Response, next: NextFunction) => {
		if (res.headersSent) {
			next(error)
			return
		}
		if (error instanceof ApiError) {
			res.status(error.statusCode).json({
				error: {
					code: error.code,
					message: error.message,
					...(error.details !== undefined ? { details: error.details } : {})
				}
			})
			return
		}
		if ((error as { type?: string })?.type === 'entity.too.large') {
			res.status(413).json({
				error: { code: 'payload_too_large', message: 'Request body is too large.' }
			})
			return
		}
		if ((error as { type?: string })?.type === 'entity.parse.failed') {
			res.status(400).json({
				error: { code: 'invalid_json', message: 'Request body is not valid JSON.' }
			})
			return
		}
		const boom = error as {
			isBoom?: boolean
			output?: { statusCode?: number; payload?: { message?: string } }
			message?: string
		}
		if (boom?.isBoom || boom?.output?.statusCode) {
			const whatsappStatusCode = boom.output?.statusCode
			logger.warn({ whatsappStatusCode, err: error }, 'WhatsApp rejected the operation')
			res.status(502).json({
				error: {
					code: 'whatsapp_error',
					message: boom.output?.payload?.message ?? boom.message ?? 'WhatsApp rejected the operation.',
					...(whatsappStatusCode ? { whatsappStatusCode } : {})
				}
			})
			return
		}
		logger.error({ err: error }, 'unhandled request error')
		res.status(500).json({
			error: { code: 'internal_error', message: 'Internal server error.' }
		})
	})

	return app
}
