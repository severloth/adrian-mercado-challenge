import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { ref } from 'vue'
import { config } from './config'

const status = ref('connecting')
let echo = null

const STATUS = { connected: 'connected', connecting: 'connecting', initialized: 'connecting' }

function connect() {
  if (echo) return echo

  echo = new Echo({
    broadcaster: 'reverb',
    Pusher,
    key: config.reverb.key,
    wsHost: config.reverb.host,
    wsPort: config.reverb.port,
    wssPort: config.reverb.port,
    forceTLS: config.reverb.scheme === 'https',
    enabledTransports: ['ws', 'wss'],
  })

  echo.connector.pusher.connection.bind('state_change', ({ current }) => {
    status.value = STATUS[current] ?? 'offline'
  })

  return echo
}

export const echoRealtime = {
  status,
  connect,

  listen(channelName, event, callback) {
    const channel = connect().channel(channelName)
    channel.listen(`.${event}`, callback)

    return () => channel.stopListening(`.${event}`, callback)
  },
}
