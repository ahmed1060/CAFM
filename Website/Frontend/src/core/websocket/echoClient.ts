import Echo from "laravel-echo";
import Pusher from "pusher-js";
export function createEcho() {
  const token = localStorage.getItem("token");
  const baseURL = import.meta.env.VITE_BASE_URL + "/broadcasting/auth";

  (window as any).Pusher = Pusher;
  return new Echo({
    broadcaster: "reverb",
    key: "tameer_reverb_key",
    wsHost: "ws.hemaiah.app",
    wsPort: 443,
    wssPort: 443,
    forceTLS: true,
    enabledTransports: ["ws", "wss"],
    authEndpoint: baseURL,
    auth: {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
    },
  });
}
