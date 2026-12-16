import { describe, expect, it } from "vitest";
import {
  asksForReason,
  bodyWithReason,
  registerOnBehalfDialog,
  requestOnBehalfReason,
  resolveOnBehalfReason,
} from "./onBehalfReason";

// P1-18 (contract C1): acting for someone else asks for a reason and sends it.
describe("on-behalf reason", () => {
  it("knows a 422 that asks for a reason", () => {
    expect(asksForReason({ errors: { reason: ["Required"] } })).toBe(true);
    expect(asksForReason({ errors: { email: ["Taken"] } })).toBe(false);
    expect(asksForReason(undefined)).toBe(false);
  });

  it("adds the reason to JSON, objects and form data", () => {
    expect(bodyWithReason('{"status":5}', "Covering")).toBe('{"status":5,"reason":"Covering"}');
    expect(bodyWithReason({ status: 5 }, "Covering")).toEqual({ status: 5, reason: "Covering" });
    const form = new FormData();
    form.set("status", "5");
    expect((bodyWithReason(form, "Covering") as FormData).get("reason")).toBe("Covering");
  });

  it("waits for the dialog's answer", async () => {
    let opened = 0;
    const unregister = registerOnBehalfDialog(() => opened++);
    const answer = requestOnBehalfReason();
    resolveOnBehalfReason("Covering");

    await expect(answer).resolves.toBe("Covering");
    expect(opened).toBe(1);
    unregister();
    await expect(requestOnBehalfReason()).resolves.toBeNull();
  });
});
