import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import OTPForm from "./OTPForm";

afterEach(cleanup);

vi.mock("react-i18next", () => ({
  initReactI18next: { type: "3rdParty", init: () => {} },
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "ar" } }),
}));
vi.mock("react-router", () => ({ useNavigate: () => vi.fn() }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({ useAuth: () => ({ isLoading: false }) }));
const verify = vi.hoisted(() => vi.fn());
vi.mock("../hooks/otp", () => ({
  useSendOtp: () => ({ mutate: vi.fn() }),
  useVerifyOtp: () => ({ mutate: verify, isPending: false }),
}));

describe("the code boxes on an Arabic page", () => {
  it("run left to right, and send the code in the order it was typed", () => {
    render(
      <ChakraProvider value={defaultSystem}>
        <div dir="rtl">
          <OTPForm />
        </div>
      </ChakraProvider>,
    );
    const boxes = screen.getAllByLabelText<HTMLInputElement>("otp.digit");
    expect(boxes).toHaveLength(6);
    expect(boxes[0].closest("[dir]")?.getAttribute("dir")).toBe("ltr");

    boxes.forEach((box, i) => fireEvent.change(box, { target: { value: String(i + 1) } }));
    fireEvent.click(screen.getByText("otp.verify"));
    expect(verify.mock.calls[0][0]).toEqual({ code: "123456" });
  });
});
