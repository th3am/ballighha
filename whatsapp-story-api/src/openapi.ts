/**
 * OpenAPI 3.1 document for the whole REST surface.
 * Served at /openapi.json and rendered by Swagger UI at /docs.
 */
const publishCommonProperties = {
	audience: { $ref: '#/components/schemas/AudienceMode' },
	recipients: {
		type: 'array',
		items: { type: 'string' },
		description: 'Optional manual override. Replaces audience resolution.'
	},
	statusMentions: {
		type: 'array',
		maxItems: 5,
		items: { type: 'string' },
		description: 'Up to 5 user or group JIDs.'
	},
	backgroundColor: { type: 'string', pattern: '^#[0-9a-fA-F]{6}$' },
	font: { type: 'integer', minimum: 0, maximum: 5 }
} as const


const baseDocument: Record<string, any> = {
	openapi: '3.1.0',
	info: {
		title: 'whatsapp-story-api',
		version: '1.0.0',
		description:
			'Publish WhatsApp Status (Stories) through Baileys with an auto-generated recipient list. No broadcast list is required. Login supports QR code and phone pairing code. Every operation is session-scoped under /api/sessions/{sessionId}/...; the "default" session keeps the original AUTH_DIR/DATA_DIR account.'
	},
	servers: [{ url: '/', description: 'Current server origin' }],
	security: [{}, { apiKeyAuth: [] }, { bearerAuth: [] }],
	tags: [
		{ name: 'Health' },
		{ name: 'Sessions', description: 'Create, list, inspect, and remove WhatsApp sessions.' },
		{
			name: 'Session',
			description:
				'Login and state routes under /api/sessions/{sessionId}/.... Set the sessionId path field (for example "default" or "work") before clicking Try it out.'
		},
		{
			name: 'Contacts',
			description:
				'Contact routes under /api/sessions/{sessionId}/contacts.... Set sessionId before clicking Try it out.'
		},
		{
			name: 'Status',
			description:
				'Status preview and publish routes under /api/sessions/{sessionId}/status/.... Set sessionId before clicking Try it out.'
		}
	],
	paths: {
		'/health': {
			get: {
				tags: ['Health'],
				summary: 'Liveness and connection state',
				security: [],
				responses: {
					'200': {
						description: 'Server is alive',
						content: {
							'application/json': {
								schema: {
									type: 'object',
									properties: {
										ok: { type: 'boolean' },
										connection: { type: 'string' },
										sessions: { type: 'integer' },
										time: { type: 'string', format: 'date-time' }
									}
								}
							}
						}
					}
				}
			}
		},
		'/api/session': {
			get: {
				tags: ['Session'],
				summary: 'Current session state',
				description:
					'Connection state, linked account, contact counts, QR availability and privacy sync state.',
				responses: {
					'200': {
						description: 'Session snapshot',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/SessionState' }
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/qr': {
			get: {
				tags: ['Session'],
				summary: 'QR login code (login method 1)',
				description:
					'Returns the current QR string, a ready-to-display data URL, and any active pairing code. Poll this while connection is "connecting". The QR refreshes automatically.',
				responses: {
					'200': {
						description: 'Current QR/pairing data',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/SessionQr' }
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/qr/image': {
			get: {
				tags: ['Session'],
				summary: 'QR login code as a PNG image (login method 1)',
				responses: {
					'200': {
						description: 'QR code PNG',
						content: {
							'image/png': { schema: { type: 'string', format: 'binary' } }
						}
					},
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/pair': {
			post: {
				tags: ['Session'],
				summary: 'Request a pairing code (login method 2)',
				description:
					'Request an 8-character pairing code for a phone number. On the phone: WhatsApp > Linked devices > Link with phone number > enter the code.',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/PairRequest' },
							example: { phoneNumber: '15550000009' }
						}
					}
				},
				responses: {
					'200': {
						description: 'Pairing code issued',
						content: {
							'application/json': {
								schema: {
									type: 'object',
									required: ['code'],
									properties: {
										code: { type: 'string', example: 'FXBKNBYV' }
									}
								}
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/connect': {
			post: {
				tags: ['Session'],
				summary: 'Open a fresh socket / new login session',
				description:
					'Use after logout or when the socket is not running. Fails with 409 if already connected.',
				responses: {
					'202': {
						description: 'Socket started',
						content: {
							'application/json': {
								schema: {
									type: 'object',
									properties: {
										ok: { type: 'boolean' },
										state: { $ref: '#/components/schemas/SessionState' }
									}
								}
							}
						}
					},
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/logout': {
			post: {
				tags: ['Session'],
				summary: 'Log out and remove local credentials',
				responses: {
					'200': {
						description: 'Logged out',
						content: {
							'application/json': {
								schema: {
									type: 'object',
									properties: { ok: { type: 'boolean' } }
								}
							}
						}
					},
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/privacy': {
			get: {
				tags: ['Session'],
				summary: 'Persisted Status privacy state',
				responses: {
					'200': {
						description: 'Privacy snapshot',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/PrivacyState' }
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/session/privacy/refresh': {
			post: {
				tags: ['Session'],
				summary: 'Re-fetch privacy settings from WhatsApp',
				responses: {
					'200': {
						description: 'Refreshed privacy state',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/PrivacyState' }
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' },
					'409': { $ref: '#/components/responses/ErrorResponse' }
				}
			}
		},
		'/api/contacts': {
			get: {
				tags: ['Contacts'],
				summary: 'List known contacts',
				parameters: [
					{
						name: 'saved',
						in: 'query',
						required: false,
						schema: { type: 'boolean', default: false },
						description: 'When true, return only contacts saved in the address book.'
					}
				],
				responses: {
					'200': {
						description: 'Contact list',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/ContactsResponse' }
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/contacts/resync': {
			post: {
				tags: ['Contacts'],
				summary: 'Re-sync app state (address book) and privacy settings',
				responses: {
					'200': {
						description: 'Resync triggered',
						content: {
							'application/json': {
								schema: {
									type: 'object',
									properties: {
										ok: { type: 'boolean' },
										contacts: {
											type: 'object',
											properties: {
												total: { type: 'integer' },
												saved: { type: 'integer' }
											}
										},
										privacy: { $ref: '#/components/schemas/PrivacyState' }
									}
								}
							}
						}
					},
					'401': { $ref: '#/components/responses/Unauthorized' },
					'409': { $ref: '#/components/responses/ErrorResponse' }
				}
			}
		},
		'/api/status/audience': {
			get: {
				tags: ['Status'],
				summary: 'Preview the auto-generated recipient audience',
				description:
					'Runs the same resolver used by publish endpoints without posting anything. Defaults to DEFAULT_STATUS_AUDIENCE (privacy).',
				parameters: [
					{
						name: 'mode',
						in: 'query',
						required: false,
						schema: {
							type: 'string',
							enum: ['privacy', 'contacts', 'all-known'],
							default: 'privacy'
						}
					},
					{
						name: 'recipients',
						in: 'query',
						required: false,
						schema: { type: 'string' },
						description:
							'Comma-separated manual user JIDs. When set, mode becomes manual.'
					}
				],
				responses: {
					'200': {
						description: 'Resolved audience',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/AudienceResolution' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/status/text': {
			post: {
				tags: ['Status'],
				summary: 'Publish a text Status',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/TextStatusRequest' },
							example: {
								text: 'Hello from the API',
								audience: 'contacts',
								backgroundColor: '#1d6ef5',
								font: 1
							}
						}
					}
				},
				responses: {
					'201': {
						description: 'Status published',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/StatusPublished' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'502': { $ref: '#/components/responses/ErrorResponse' },
					'503': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/status/image': {
			post: {
				tags: ['Status'],
				summary: 'Publish an image Status',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/ImageStatusRequest' },
							example: {
								image: { url: 'https://example.com/photo.jpg' },
								caption: 'Photo status',
								audience: 'contacts'
							}
						}
					}
				},
				responses: {
					'201': {
						description: 'Status published',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/StatusPublished' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'502': { $ref: '#/components/responses/ErrorResponse' },
					'503': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/status/video': {
			post: {
				tags: ['Status'],
				summary: 'Publish a video Status',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/VideoStatusRequest' },
							example: {
								video: { url: 'https://example.com/clip.mp4' },
								caption: 'Video status',
								audience: 'contacts'
							}
						}
					}
				},
				responses: {
					'201': {
						description: 'Status published',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/StatusPublished' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'502': { $ref: '#/components/responses/ErrorResponse' },
					'503': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/status/audio': {
			post: {
				tags: ['Status'],
				summary: 'Publish an audio or voice Status',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/AudioStatusRequest' },
							example: {
								audio: { url: 'https://example.com/voice.ogg' },
								ptt: true,
								audience: 'contacts'
							}
						}
					}
				},
				responses: {
					'201': {
						description: 'Status published',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/StatusPublished' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'502': { $ref: '#/components/responses/ErrorResponse' },
					'503': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		},
		'/api/status/voice': {
			post: {
				tags: ['Status'],
				summary: 'Publish a recorded voice note Status',
				description: 'Same as /api/status/audio with ptt forced to true.',
				requestBody: {
					required: true,
					content: {
						'application/json': {
							schema: { $ref: '#/components/schemas/VoiceStatusRequest' },
							example: {
								audio: { base64: 'UklGR…' },
								seconds: 12,
								mimetype: 'audio/ogg; codecs=opus',
								audience: 'contacts'
							}
						}
					}
				},
				responses: {
					'201': {
						description: 'Status published',
						content: {
							'application/json': {
								schema: { $ref: '#/components/schemas/StatusPublished' }
							}
						}
					},
					'400': { $ref: '#/components/responses/ErrorResponse' },
					'409': { $ref: '#/components/responses/ErrorResponse' },
					'502': { $ref: '#/components/responses/ErrorResponse' },
					'503': { $ref: '#/components/responses/ErrorResponse' },
					'401': { $ref: '#/components/responses/Unauthorized' }
				}
			}
		}
	},
	components: {
		securitySchemes: {
			apiKeyAuth: {
				type: 'apiKey',
				in: 'header',
				name: 'x-api-key',
				description: 'Only needed when API_KEY is configured.'
			},
			bearerAuth: {
				type: 'http',
				scheme: 'bearer',
				description: 'Only needed when API_KEY is configured.'
			}
		},
		responses: {
			Unauthorized: {
				description: 'Missing or invalid API key',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/Error' }
					}
				}
			},
			ErrorResponse: {
				description: 'Request failed',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/Error' }
					}
				}
			}
		},
		schemas: {
			Error: {
				type: 'object',
				required: ['error'],
				properties: {
					error: {
						type: 'object',
						required: ['code', 'message'],
						properties: {
							code: { type: 'string', example: 'no_audience' },
							message: { type: 'string' },
							details: {}
						}
					}
				}
			},
			SessionState: {
				type: 'object',
				properties: {
					connection: {
						type: 'string',
						enum: ['starting', 'connecting', 'open', 'close', 'logged_out']
					},
					registered: { type: 'boolean' },
					me: {
						type: ['object', 'null'],
						properties: {
							id: { type: 'string' },
							lid: { type: 'string' },
							name: { type: 'string' }
						}
					},
					hasQr: { type: 'boolean' },
					hasPairingCode: { type: 'boolean' },
					lastDisconnect: {},
					contacts: {
						type: 'object',
						properties: {
							total: { type: 'integer' },
							saved: { type: 'integer' }
						}
					},
					privacy: { $ref: '#/components/schemas/PrivacyState' }
				}
			},
			SessionQr: {
				type: 'object',
				properties: {
					qr: { type: ['string', 'null'] },
					qrDataUrl: {
						type: ['string', 'null'],
						description: 'data:image/png;base64,… ready for an <img> tag'
					},
					pairingCode: { type: ['string', 'null'] }
				}
			},
			PairRequest: {
				type: 'object',
				required: ['phoneNumber'],
				additionalProperties: false,
				properties: {
					phoneNumber: {
						type: 'string',
						description: 'Country code + number, digits only optional',
						example: '15550000009'
					}
				}
			},
			PrivacyState: {
				type: 'object',
				properties: {
					synced: { type: 'boolean' },
					action: {
						type: ['object', 'null'],
						properties: {
							mode: { type: ['integer', 'string'] },
							userJid: { type: 'array', items: { type: 'string' } },
							customLists: { type: 'array', items: { type: 'object' } }
						}
					},
					settings: {
						type: ['object', 'null'],
						additionalProperties: { type: 'string' }
					}
				}
			},
			Contact: {
				type: 'object',
				properties: {
					id: { type: 'string' },
					lid: { type: 'string' },
					phoneNumber: { type: 'string' },
					name: { type: 'string' },
					notify: { type: 'string' },
					username: { type: 'string' },
					verifiedName: { type: 'string' },
					saved: { type: 'boolean' },
					updatedAt: { type: 'integer' }
				}
			},
			ContactsResponse: {
				type: 'object',
				properties: {
					total: { type: 'integer' },
					saved: { type: 'integer' },
					contacts: { type: 'array', items: { $ref: '#/components/schemas/Contact' } }
				}
			},
			AudienceMode: {
				type: 'string',
				enum: ['privacy', 'contacts', 'all-known']
			},
			AudienceResolution: {
				type: 'object',
				properties: {
					requestedMode: {
						type: 'string',
						enum: ['privacy', 'contacts', 'all-known', 'manual']
					},
					source: {
						type: 'string',
						enum: [
							'manual',
							'contacts',
							'known',
							'status-privacy',
							'privacy-settings'
						]
					},
					privacyMode: {
						type: 'string',
						enum: [
							'ALLOW_LIST',
							'DENY_LIST',
							'CONTACTS',
							'CLOSE_FRIENDS',
							'CUSTOM_LIST'
						]
					},
					statusSetting: {
						type: 'string',
						enum: ['contacts', 'allowlist', 'denylist'],
						description: 'Value written to the Status stanza <meta status_setting>.'
					},
					recipients: { type: 'array', items: { type: 'string' } },
					totalContacts: { type: 'integer' },
					totalSaved: { type: 'integer' }
				}
			},
			MediaSource: {
				oneOf: [
					{
						type: 'object',
						required: ['url'],
						additionalProperties: false,
						properties: {
							url: { type: 'string', format: 'uri' }
						}
					},
					{
						type: 'object',
						required: ['base64'],
						additionalProperties: false,
						properties: {
							base64: { type: 'string' }
						}
					},
					{
						type: 'object',
						required: ['path'],
						additionalProperties: false,
						properties: {
							path: { type: 'string' }
						}
					}
				]
			},
			TextStatusRequest: {
				type: 'object',
				required: ['text'],
				additionalProperties: false,
				properties: {
					text: { type: 'string', minLength: 1, maxLength: 700 },
					...publishCommonProperties
				}
			},
			ImageStatusRequest: {
				type: 'object',
				required: ['image'],
				additionalProperties: false,
				properties: {
					image: { $ref: '#/components/schemas/MediaSource' },
					caption: { type: 'string', maxLength: 1024 },
					mimetype: { type: 'string' },
					...publishCommonProperties
				}
			},
			VideoStatusRequest: {
				type: 'object',
				required: ['video'],
				additionalProperties: false,
				properties: {
					video: { $ref: '#/components/schemas/MediaSource' },
					caption: { type: 'string', maxLength: 1024 },
					mimetype: { type: 'string' },
					...publishCommonProperties
				}
			},
			AudioStatusRequest: {
				type: 'object',
				required: ['audio'],
				additionalProperties: false,
				properties: {
					audio: { $ref: '#/components/schemas/MediaSource' },
					ptt: { type: 'boolean', default: true },
					seconds: { type: 'integer', minimum: 1 },
					mimetype: { type: 'string' },
					...publishCommonProperties
				}
			},
			VoiceStatusRequest: {
				type: 'object',
				required: ['audio'],
				additionalProperties: false,
				properties: {
					audio: { $ref: '#/components/schemas/MediaSource' },
					seconds: { type: 'integer', minimum: 1 },
					mimetype: { type: 'string' },
					...publishCommonProperties
				}
			},
			StatusPublished: {
				type: 'object',
				properties: {
					messageId: { type: 'string' },
					key: {
						type: 'object',
						properties: {
							remoteJid: { type: 'string', example: 'status@broadcast' },
							fromMe: { type: 'boolean' },
							id: { type: 'string' },
							participant: { type: 'string' }
						}
					},
					audience: {
						allOf: [
							{ $ref: '#/components/schemas/AudienceResolution' },
							{
								type: 'object',
								properties: {
									recipientCount: { type: 'integer' }
								}
							}
						]
					},
					statusJidList: { type: 'array', items: { type: 'string' } }
				}
			}
		}
	}
}

// ---- multi-session paths ------------------------------------------------
const paths = baseDocument.paths as Record<string, Record<string, any>>

const sessionIdParameter = {
	name: 'sessionId',
	in: 'path',
	required: true,
	schema: { type: 'string', default: 'default', example: 'work' },
	description:
		'Session id. "default" keeps the original AUTH_DIR/DATA_DIR account; use GET /api/sessions to list every session.'
}

const scopedPathPairs: Array<[string, string]> = [
	['/api/session', '/api/sessions/{sessionId}'],
	['/api/session/qr', '/api/sessions/{sessionId}/qr'],
	['/api/session/qr/image', '/api/sessions/{sessionId}/qr/image'],
	['/api/session/pair', '/api/sessions/{sessionId}/pair'],
	['/api/session/connect', '/api/sessions/{sessionId}/connect'],
	['/api/session/logout', '/api/sessions/{sessionId}/logout'],
	['/api/session/privacy', '/api/sessions/{sessionId}/privacy'],
	['/api/session/privacy/refresh', '/api/sessions/{sessionId}/privacy/refresh'],
	['/api/contacts', '/api/sessions/{sessionId}/contacts'],
	['/api/contacts/resync', '/api/sessions/{sessionId}/contacts/resync'],
	['/api/status/audience', '/api/sessions/{sessionId}/status/audience'],
	['/api/status/text', '/api/sessions/{sessionId}/status/text'],
	['/api/status/image', '/api/sessions/{sessionId}/status/image'],
	['/api/status/video', '/api/sessions/{sessionId}/status/video'],
	['/api/status/audio', '/api/sessions/{sessionId}/status/audio'],
	['/api/status/voice', '/api/sessions/{sessionId}/status/voice']
]

for (const [legacyPath, scopedPath] of scopedPathPairs) {
	const original = paths[legacyPath]
	if (!original) continue
	const cloned = structuredClone(original)
	for (const operation of Object.values(cloned)) {
		if (!operation || typeof operation !== 'object') continue
		const op = operation as Record<string, any>
		const existing = Array.isArray(op.parameters) ? op.parameters : []
		op.parameters = [sessionIdParameter, ...existing]
	}
	paths[scopedPath] = cloned
	// The single-session legacy path is removed: every operation needs a session id.
	delete paths[legacyPath]
}

paths['/api/sessions'] = {
	get: {
		tags: ['Sessions'],
		summary: 'List all WhatsApp sessions',
		responses: {
			'200': {
				description: 'Registered sessions',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/SessionList' }
					}
				}
			},
			'401': { $ref: '#/components/responses/Unauthorized' }
		}
	},
	post: {
		tags: ['Sessions'],
		summary: 'Create and start a new WhatsApp session',
		description:
			'Creates an isolated credentials/data directory under SESSIONS_DIR and opens a Baileys socket. The response includes the new session id; poll /api/sessions/{sessionId}/qr or call /api/sessions/{sessionId}/pair to log in.',
		requestBody: {
			required: false,
			content: {
				'application/json': {
					schema: { $ref: '#/components/schemas/CreateSessionRequest' },
					example: { id: 'work' }
				}
			}
		},
		responses: {
			'201': {
				description: 'Session created',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/CreateSessionResponse' }
					}
				}
			},
			'400': { $ref: '#/components/responses/ErrorResponse' },
			'409': { $ref: '#/components/responses/ErrorResponse' },
			'401': { $ref: '#/components/responses/Unauthorized' }
		}
	}
}

const sessionItemPath = paths['/api/sessions/{sessionId}']
if (sessionItemPath) {
	sessionItemPath.delete = {
		tags: ['Sessions'],
		summary: 'Stop and remove a session',
		description:
			'Stops the socket and deletes the session directory, including its WhatsApp credentials and stored contacts. The default session cannot be removed; log it out instead.',
		parameters: [sessionIdParameter],
		responses: {
			'200': {
				description: 'Session removed',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/DeleteSessionResponse' }
					}
				}
			},
			'404': { $ref: '#/components/responses/ErrorResponse' },
			'409': { $ref: '#/components/responses/ErrorResponse' },
			'401': { $ref: '#/components/responses/Unauthorized' }
		}
	}
}

paths['/api/sessions/{sessionId}/info'] = {
	get: {
		tags: ['Session'],
		summary: 'Linked account profile',
		description:
			'Returns the phone number, profile name, profile picture URLs, and about text of the linked WhatsApp account for this session.',
		parameters: [sessionIdParameter],
		responses: {
			'200': {
				description: 'Account profile',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/SessionProfileInfo' }
					}
				}
			},
			'401': { $ref: '#/components/responses/Unauthorized' },
			'404': { $ref: '#/components/responses/ErrorResponse' },
			'503': { $ref: '#/components/responses/ErrorResponse' }
		}
	}
}

paths['/api/sessions/{sessionId}/statuses'] = {
	get: {
		tags: ['Status'],
		summary: 'List current own Status updates',
		description:
			'Returns own personal Status posts that are still active (under 24 hours) and that this session has observed: Statuses published through this API or sent from the phone and synced to this linked device. Statuses published before this session ever received them cannot be fetched from Baileys; keep the session connected to capture phone-published Status updates.',
		parameters: [sessionIdParameter],
		responses: {
			'200': {
				description: 'Active own Status updates, newest first',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/StatusList' }
					}
				}
			},
			'401': { $ref: '#/components/responses/Unauthorized' },
			'404': { $ref: '#/components/responses/ErrorResponse' }
		}
	}
}

const statusIdParameter = {
	name: 'statusId',
	in: 'path',
	required: true,
	schema: { type: 'string' },
	description: 'Message id of the Status update.'
}

paths['/api/sessions/{sessionId}/statuses/all'] = {
	get: {
		tags: ['Status'],
		summary: 'List all active Status updates seen by this session',
		description:
			'Returns every active personal Status update (under 24 hours) this session observed: own posts and Status updates from contacts. Includes sender information and fromMe on each record.',
		parameters: [sessionIdParameter],
		responses: {
			'200': {
				description: 'Active Status updates, newest first',
				content: {
					'application/json': {
						schema: { $ref: '#/components/schemas/StatusList' }
					}
				}
			},
			'401': { $ref: '#/components/responses/Unauthorized' },
			'404': { $ref: '#/components/responses/ErrorResponse' }
		}
	}
}

paths['/api/sessions/{sessionId}/statuses/{statusId}'] = {
	delete: {
		tags: ['Status'],
		summary: 'Delete (revoke) one of your own Status updates',
		description:
			'Sends a revoke for one of your own active Status updates and removes it from the local Status list.',
		parameters: [sessionIdParameter, statusIdParameter],
		responses: {
			'200': {
				description: 'Status revoked',
				content: {
					'application/json': {
						schema: {
							type: 'object',
							properties: {
								ok: { type: 'boolean' },
								id: { type: 'string' }
							}
						}
					}
				}
			},
			'400': { $ref: '#/components/responses/ErrorResponse' },
			'401': { $ref: '#/components/responses/Unauthorized' },
			'404': { $ref: '#/components/responses/ErrorResponse' },
			'503': { $ref: '#/components/responses/ErrorResponse' }
		}
	}
}

baseDocument.components.schemas.SessionProfileInfo = {
	type: 'object',
	properties: {
		session: { type: 'string' },
		jid: { type: ['string', 'null'], example: '15550000009@s.whatsapp.net' },
		lid: { type: ['string', 'null'], example: '123456789012345@lid' },
		phoneNumber: { type: ['string', 'null'], example: '15550000009' },
		name: { type: ['string', 'null'], example: 'Profile Name' },
		profilePictureUrl: { type: ['string', 'null'], format: 'uri' },
		profilePicturePreviewUrl: { type: ['string', 'null'], format: 'uri' },
		about: { type: ['string', 'null'], example: 'Available' },
		aboutSetAt: { type: ['string', 'null'], format: 'date-time' }
	}
}

baseDocument.components.schemas.StatusMedia = {
	type: 'object',
	properties: {
		mimetype: { type: 'string' },
		fileLength: { type: 'integer' },
		width: { type: 'integer' },
		height: { type: 'integer' },
		seconds: { type: 'integer' },
		url: { type: 'string' },
		directPath: { type: 'string' },
		thumbnailBase64: { type: 'string' },
		ptt: { type: 'boolean' },
		ptv: { type: 'boolean' }
	}
}

baseDocument.components.schemas.StatusRecord = {
	type: 'object',
	properties: {
		id: { type: 'string' },
		timestamp: { type: 'integer', description: 'Unix seconds' },
		expiresAt: { type: 'integer', description: 'Unix seconds; timestamp + 24h' },
		type: {
			type: 'string',
			enum: ['text', 'image', 'video', 'audio', 'unknown']
		},
		text: { type: 'string' },
		caption: { type: 'string' },
		backgroundColor: { type: 'string' },
		font: { type: 'integer' },
		media: { $ref: '#/components/schemas/StatusMedia' },
		statusKind: { type: 'string' },
		source: { type: 'string', enum: ['api', 'sync'] },
		fromMe: { type: 'boolean' },
		sender: { type: 'string', description: 'Sender JID for a contact Status' },
		senderName: { type: 'string' },
		key: {
			type: 'object',
			properties: {
				id: { type: 'string' },
				remoteJid: { type: 'string', example: 'status@broadcast' },
				participant: { type: 'string' }
			}
		}
	}
}

baseDocument.components.schemas.StatusList = {
	type: 'object',
	properties: {
		session: { type: 'string' },
		count: { type: 'integer' },
		statuses: {
			type: 'array',
			items: { $ref: '#/components/schemas/StatusRecord' }
		}
	}
}

baseDocument.components.schemas.SessionSummary = {
	type: 'object',
	properties: {
		id: { type: 'string', example: 'work' },
		default: { type: 'boolean' },
		connection: {
			type: 'string',
			enum: ['starting', 'connecting', 'open', 'close', 'logged_out']
		},
		registered: { type: 'boolean' },
		me: {
			type: ['object', 'null'],
			properties: {
				id: { type: 'string' },
				name: { type: 'string' },
				lid: { type: 'string' }
			}
		},
		hasQr: { type: 'boolean' },
		hasPairingCode: { type: 'boolean' },
		contacts: {
			type: 'object',
			properties: {
				total: { type: 'integer' },
				saved: { type: 'integer' }
			}
		},
		privacySynced: { type: 'boolean' }
	}
}

baseDocument.components.schemas.SessionList = {
	type: 'object',
	properties: {
		count: { type: 'integer' },
		sessions: {
			type: 'array',
			items: { $ref: '#/components/schemas/SessionSummary' }
		}
	}
}

baseDocument.components.schemas.CreateSessionRequest = {
	type: 'object',
	additionalProperties: false,
	properties: {
		id: {
			type: 'string',
			pattern: '^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$'
		}
	}
}

baseDocument.components.schemas.CreateSessionResponse = {
	type: 'object',
	properties: {
		session: { $ref: '#/components/schemas/SessionSummary' }
	}
}

baseDocument.components.schemas.DeleteSessionResponse = {
	type: 'object',
	properties: {
		ok: { type: 'boolean' },
		id: { type: 'string' }
	}
}

export const openApiDocument = baseDocument

export function swaggerUiHtml(): string {
	return `<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>whatsapp-story-api — Swagger UI</title>
  <link rel="stylesheet" href="/docs-assets/swagger-ui.css" />
  <style>body { margin: 0; } .topbar { display: none; }</style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="/docs-assets/swagger-ui-bundle.js"></script>
  <script src="/docs-assets/swagger-ui-standalone-preset.js"></script>
  <script>
    window.onload = function () {
      window.ui = SwaggerUIBundle({
        url: '/openapi.json',
        dom_id: '#swagger-ui',
        deepLinking: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: 1,
        displayRequestDuration: true,
        tryItOutEnabled: true,
        presets: [SwaggerUIBundle.presets.apis, SwaggerUIStandalonePreset],
        layout: 'StandaloneLayout'
      });
    };
  </script>
</body>
</html>`
}
