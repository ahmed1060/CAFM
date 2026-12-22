import { AxiosError, type AxiosResponse } from "axios";
import { describe, expect, it, vi } from "vitest";
import { applyServerErrors, errorStatus, fieldErrors } from "./serverErrors";

// P1-22 (FE-09): a 422's messages land on the form's own fields.
function apiError(status: number, data: unknown) {
  return new AxiosError("failed", "ERR_BAD_REQUEST", undefined, undefined, { status, data } as AxiosResponse);
}

describe("server errors", () => {
  it("reads the first message of each field of a 422", () => {
    const error = apiError(422, { errors: { email: ["Taken", "Other"], "name.en": "Required" } });

    expect(errorStatus(error)).toBe(422);
    expect(fieldErrors(error)).toEqual({ email: "Taken", "name.en": "Required" });
  });

  it("puts them on the form, focusing the first", () => {
    const setError = vi.fn();
    const applied = applyServerErrors(apiError(422, { errors: { email: ["Taken"], phone: ["Bad"] } }), setError);

    expect(applied).toBe(true);
    expect(setError).toHaveBeenCalledWith("email", { type: "server", message: "Taken" }, { shouldFocus: true });
    expect(setError).toHaveBeenCalledWith("phone", { type: "server", message: "Bad" }, { shouldFocus: false });
  });

  it("leaves other failures to the toast", () => {
    const setError = vi.fn();

    expect(applyServerErrors(apiError(500, { message: "Oops" }), setError)).toBe(false);
    expect(applyServerErrors(new Error("network"), setError)).toBe(false);
    expect(setError).not.toHaveBeenCalled();
  });
});
