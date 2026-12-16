import { fireEvent, render, screen } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";

// P1-41 (A11Y-01, A11Y-02): clickable cards and rows work from the keyboard; icon buttons have names.
vi.mock("@/core/lib/i18n", async () => {
  const { i18nStub } = await import("@/test/i18nStub");
  return { default: await i18nStub("en", { a11y: { view: "View" } }) };
});

const { a11yLabel, keyboardClick } = await import("./a11y");

describe("keyboardClick", () => {
  it("is a focusable button that Enter and Space click", () => {
    const onClick = vi.fn();
    render(
      <div {...keyboardClick} onClick={onClick}>
        Technician card
      </div>,
    );
    const card = screen.getByRole("button", { name: "Technician card" });

    expect(card.tabIndex).toBe(0);
    fireEvent.keyDown(card, { key: "Enter" });
    fireEvent.keyDown(card, { key: " " });
    fireEvent.keyDown(card, { key: "a" });
    expect(onClick).toHaveBeenCalledTimes(2);
  });

  it("ignores keys pressed on something inside it", () => {
    const onClick = vi.fn();
    render(
      <div {...keyboardClick} onClick={onClick}>
        <input aria-label="inner" />
      </div>,
    );
    fireEvent.keyDown(screen.getByLabelText("inner"), { key: "Enter" });

    expect(onClick).not.toHaveBeenCalled();
  });

  it("names icon buttons", () => {
    expect(a11yLabel("view")).toBe("View");
  });
});
