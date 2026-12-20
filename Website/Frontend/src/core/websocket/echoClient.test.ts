import { describe, expect, it } from "vitest";
import { reverbConnection } from "./echoClient";

const securePage = { hostname: "app.example.test", protocol: "https:" };
const devPage = { hostname: "192.0.2.10", protocol: "http:" };

describe("reverbConnection", () => {
  it("uses the build's host over wss on port 443", () => {
    expect(
      reverbConnection({ VITE_REVERB_HOST: "ws.example.test" }, securePage),
    ).toEqual({
      wsHost: "ws.example.test",
      wsPort: 443,
      wssPort: 443,
      forceTLS: true,
    });
  });

  it("uses plain ws on port 80 for a development server without TLS", () => {
    expect(
      reverbConnection(
        { VITE_REVERB_HOST: "192.0.2.10", VITE_REVERB_SCHEME: "http" },
        devPage,
      ),
    ).toEqual({
      wsHost: "192.0.2.10",
      wsPort: 80,
      wssPort: 80,
      forceTLS: false,
    });
  });

  it("takes an explicit port", () => {
    expect(
      reverbConnection(
        {
          VITE_REVERB_HOST: "192.0.2.10",
          VITE_REVERB_SCHEME: "http",
          VITE_REVERB_PORT: "8080",
        },
        devPage,
      ).wsPort,
    ).toBe(8080);
  });

  it("never falls back to another server: without settings it uses the page's own", () => {
    expect(
      reverbConnection(
        { VITE_REVERB_HOST: "", VITE_REVERB_SCHEME: "" },
        devPage,
      ),
    ).toEqual({
      wsHost: "192.0.2.10",
      wsPort: 80,
      wssPort: 80,
      forceTLS: false,
    });
    expect(reverbConnection({}, securePage)).toMatchObject({
      wsHost: "app.example.test",
      forceTLS: true,
    });
  });
});
