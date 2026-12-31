export class ApiError extends Error {
	readonly statusCode: number
	readonly code: string
	readonly details?: unknown

	constructor(statusCode: number, code: string, message: string, details?: unknown) {
		super(message)
		this.name = 'ApiError'
		this.statusCode = statusCode
		this.code = code
		this.details = details
	}
}

export function badRequest(code: string, message: string, details?: unknown): ApiError {
	return new ApiError(400, code, message, details)
}

export function conflict(code: string, message: string, details?: unknown): ApiError {
	return new ApiError(409, code, message, details)
}

export function notFound(code: string, message: string): ApiError {
	return new ApiError(404, code, message)
}

export function notConnected(message = 'WhatsApp is not connected. Scan the QR or pair first.'): ApiError {
	return new ApiError(503, 'not_connected', message)
}
