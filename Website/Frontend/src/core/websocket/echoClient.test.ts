import { describe, expect, it } from "vitest";
import { reverbConnection } from "./echoClient";

describe("reverbConnection", () => {
  it("uses wss on port 443 by default", () => {
    expect(reverbConnection({ VITE_REVERB_HOST: "ws.example.test" })).toEqual({
      wsHost: "ws.example.test",
      wsPort: 443,
      wssPort: 443,
      forceTLS: true,
    });
  });

  it("uses plain ws on port 80 for a development server without TLS", () => {
    expect(
      reverbConnection({ VITE_REVERB_HOST: "192.0.2.10", VITE_REVERB_SCHEME: "http" }),
    ).toEqual({ wsHost: "192.0.2.10", wsPort: 80, wssPort: 80, forceTLS: false });
  });

  it("takes an explicit port", () => {
    expect(
      reverbConnection({
        VITE_REVERB_HOST: "192.0.2.10",
        VITE_REVERB_SCHEME: "http",
        VITE_REVERB_PORT: "8080",
      }).wsPort,
    ).toBe(8080);
  });
});
