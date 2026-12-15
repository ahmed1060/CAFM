import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

// One Echo connection for the signed-in user (P1-22, FE-04, API-08).
// It is created on first use after sign-in, not when a module loads, and every private-channel
// authorisation reads the current token, so a sign-in without a page reload (or as another user)
// authorises with the right token. Sign-out calls disconnectEcho().

let echo: Echo<"reverb"> | null = null;

const authEndpoint = `${import.meta.env.VITE_BASE_URL ?? ""}/broadcasting/auth`;

function createEcho(): Echo<"reverb"> {
  (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

  return new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY ?? "tameer_reverb_key",
    wsHost: import.meta.env.VITE_REVERB_HOST ?? "ws.hemaiah.app",
    wsPort: 443,
    wssPort: 443,
    forceTLS: true,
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
