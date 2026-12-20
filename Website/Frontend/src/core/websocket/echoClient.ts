import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

// One Echo connection for the signed-in user (P1-22, FE-04, API-08).
// It is created on first use after sign-in, not when a module loads, and every private-channel
// authorisation reads the current token, so a sign-in without a page reload (or as another user)
// authorises with the right token. Sign-out calls disconnectEcho().

let echo: Echo<"reverb"> | null = null;

const authEndpoint = `${import.meta.env.VITE_BASE_URL ?? ""}/broadcasting/auth`;

type ReverbSettings = Pick<
  ImportMetaEnv,
  "VITE_REVERB_HOST" | "VITE_REVERB_PORT" | "VITE_REVERB_SCHEME"
>;

type Page = Pick<Location, "hostname" | "protocol">;

/**
 * Where the websocket connects: the build's VITE_REVERB_* settings, otherwise the server the web
 * app itself was loaded from, over TLS when the page is. A build never falls back to another
 * server (owner, 20 Dec 2026: a development build must not reach the live system). An internal
 * server without TLS sets VITE_REVERB_SCHEME=http (port 80 unless VITE_REVERB_PORT).
 */
export function reverbConnection(
  env: ReverbSettings,
  page: Page = window.location,
) {
  // `||`, not `??`: an unset GitHub variable reaches the build as an empty string.
  const scheme = env.VITE_REVERB_SCHEME || page.protocol.replace(":", "");
  const tls = scheme !== "http";
  const port = Number(env.VITE_REVERB_PORT) || (tls ? 443 : 80);
  return {
    wsHost: env.VITE_REVERB_HOST || page.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: tls,
  };
}

function createEcho(): Echo<"reverb"> {
  (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

  return new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY ?? "",
    ...reverbConnection(import.meta.env),
    enabledTransports: ["ws", "wss"],
    authorizer: (channel: { name: string }) => ({
      authorize: (
        socketId: string,
        callback: (error: Error | null, data: { auth: string } | null) => void,
      ) => {
        // Plain axios, not the app's client: a failed channel authorisation shouldn't raise
        // the app's error toasts or its sign-out on 401.
        axios
          .post(
            authEndpoint,
            { socket_id: socketId, channel_name: channel.name },
            {
              headers: {
                Authorization: `Bearer ${localStorage.getItem("token") ?? ""}`,
                Accept: "application/json",
              },
            },
          )
          .then((response) => callback(null, response.data))
          .catch((error: Error) => callback(error, null));
      },
    }),
  });
}

export function getEcho(): Echo<"reverb"> {
  if (!echo) {
    echo = createEcho();
  }
  return echo;
}

export function disconnectEcho(): void {
  echo?.disconnect();
  echo = null;
}
