const env = import.meta.env

export const config = {
  apiUrl: env.VITE_API_URL ?? 'http://localhost:8000/api',
  reverb: {
    key: env.VITE_REVERB_APP_KEY ?? 'auctions-key',
    host: env.VITE_REVERB_HOST ?? 'localhost',
    port: Number(env.VITE_REVERB_PORT ?? 8080),
    scheme: env.VITE_REVERB_SCHEME ?? 'http',
  },
}
