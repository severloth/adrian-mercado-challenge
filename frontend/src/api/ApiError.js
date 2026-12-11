export class ApiError extends Error {
  constructor(status, message, { code = null, context = null, errors = null } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.context = context
    this.errors = errors
  }

  get isValidation() {
    return this.status === 422 && this.errors !== null
  }

  get isUnauthenticated() {
    return this.status === 401
  }

  fieldErrors() {
    return Object.fromEntries(Object.entries(this.errors ?? {}).map(([field, messages]) => [field, messages[0]]))
  }
}
