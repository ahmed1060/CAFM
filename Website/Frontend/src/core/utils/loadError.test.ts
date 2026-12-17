import { AxiosError, AxiosHeaders } from "axios";
import { describe, expect, it } from "vitest";
import { loadErrorKind } from "./loadError";

function httpError(status: number): AxiosError {
  return new AxiosError("Request failed", "ERR_BAD_REQUEST", undefined, undefined, {
    status,
    statusText: "",
    data: {},
    headers: {},
    config: { headers: new AxiosHeaders() },
  });
}

// P1-32: a record the user can't see says so, instead of "failed to load".
describe("loadErrorKind", () => {
  it("reads 403 as no access and 404 as gone", () => {
    expect(loadErrorKind(httpError(403))).toBe("forbidden");
    expect(loadErrorKind(httpError(404))).toBe("not_found");
  });

  it("reads anything else as a failure to retry", () => {
    expect(loadErrorKind(httpError(500))).toBe("failed");
    expect(loadErrorKind(new Error("offline"))).toBe("failed");
    expect(loadErrorKind(undefined)).toBe("failed");
  });
});
