import assert from 'node:assert/strict'
import { test } from 'node:test'
import SwaggerParser from '@apidevtools/swagger-parser'
import { openApiDocument, swaggerUiHtml } from '../src/openapi.js'

test('the OpenAPI document validates against the OpenAPI 3.1 schema', async () => {
	const parser = new SwaggerParser()
	await parser.validate(structuredClone(openApiDocument) as never)
	assert.equal(parser.api.openapi, '3.1.0')
})

test('OpenAPI document is 3.1 and covers login, contacts, and status routes', () => {
	assert.equal(openApiDocument.openapi, '3.1.0')
	const paths = Object.keys(openApiDocument.paths)
	for (const expected of [
		'/health',
		'/api/sessions',
		'/api/sessions/{sessionId}',
		'/api/sessions/{sessionId}/info',
		'/api/sessions/{sessionId}/statuses',
		'/api/sessions/{sessionId}/statuses/all',
		'/api/sessions/{sessionId}/statuses/{statusId}',
		'/api/sessions/{sessionId}/qr',
		'/api/sessions/{sessionId}/qr/image',
		'/api/sessions/{sessionId}/pair',
		'/api/sessions/{sessionId}/connect',
		'/api/sessions/{sessionId}/logout',
		'/api/sessions/{sessionId}/privacy',
		'/api/sessions/{sessionId}/privacy/refresh',
		'/api/sessions/{sessionId}/contacts',
		'/api/sessions/{sessionId}/contacts/resync',
		'/api/sessions/{sessionId}/status/audience',
		'/api/sessions/{sessionId}/status/text',
		'/api/sessions/{sessionId}/status/image',
		'/api/sessions/{sessionId}/status/video',
		'/api/sessions/{sessionId}/status/audio',
		'/api/sessions/{sessionId}/status/voice'
	]) {
		assert.ok(paths.includes(expected), `missing path ${expected}`)
	}
})

test('no legacy single-session paths remain in the document', () => {
	const paths = Object.keys(openApiDocument.paths)
	for (const legacy of [
		'/api/session',
		'/api/session/qr',
		'/api/contacts',
		'/api/status/text',
		'/api/status/image',
		'/api/status/voice'
	]) {
		assert.ok(!paths.includes(legacy), `legacy path still documented: ${legacy}`)
	}
	for (const pathKey of paths) {
		if (pathKey === '/health' || pathKey === '/api/sessions') continue
		assert.ok(pathKey.startsWith('/api/sessions/'), `unexpected non-session path ${pathKey}`)
	}
})

test('session-scoped paths carry a path parameter', () => {
	const paths = openApiDocument.paths as Record<string, Record<string, any>>
	for (const [pathKey, item] of Object.entries(paths)) {
		if (!pathKey.includes('{sessionId}')) continue
		for (const [method, operation] of Object.entries(item)) {
			if (!['get', 'post', 'delete', 'put', 'patch'].includes(method)) continue
			const params = Array.isArray(operation.parameters) ? operation.parameters : []
			assert.ok(
				params.some((p: { name?: string; in?: string }) => p.name === 'sessionId' && p.in === 'path'),
				`${method.toUpperCase()} ${pathKey} is missing the sessionId path parameter`
			)
		}
	}
})

test('Swagger UI HTML loads the bundled latest UI from /docs-assets', () => {
	const html = swaggerUiHtml()
	assert.match(html, /\/docs-assets\/swagger-ui\.css/)
	assert.match(html, /\/docs-assets\/swagger-ui-bundle\.js/)
	assert.match(html, /url: '\/openapi\.json'/)
	assert.match(html, /SwaggerUIBundle/)
})

test('every request schema rejects extra properties and references resolve', () => {
	const schemas = openApiDocument.components.schemas as Record<string, unknown>
	const refs = new Set<string>()
	const walk = (value: unknown): void => {
		if (Array.isArray(value)) {
			for (const item of value) walk(item)
			return
		}
		if (value && typeof value === 'object') {
			const record = value as Record<string, unknown>
			if (typeof record.$ref === 'string' && record.$ref.startsWith('#/components/schemas/')) {
				refs.add(record.$ref.slice('#/components/schemas/'.length))
			}
			for (const child of Object.values(record)) walk(child)
		}
	}
	walk(openApiDocument)
	for (const name of refs) {
		assert.ok(name in schemas, `unresolved schema ref ${name}`)
	}
	for (const name of [
		'TextStatusRequest',
		'ImageStatusRequest',
		'VideoStatusRequest',
		'AudioStatusRequest',
		'VoiceStatusRequest'
	]) {
		const schema = schemas[name] as { additionalProperties?: unknown; properties?: Record<string, unknown> }
		assert.equal(schema.additionalProperties, false, `${name} must reject extra properties`)
		assert.ok(schema.properties?.audience, `${name} must expose audience`)
	}
})
