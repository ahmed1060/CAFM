import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { render, screen } from "@testing-library/react";
import { expect, it, vi } from "vitest";
import type { AssetsType } from "../../types/assets.types";
import QrCodeModal from "./QrCodeModal";

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("../../hooks/assetsMutations", () => ({
  useDownloadQR: () => ({ mutate: vi.fn(), isPending: false }),
}));

it("names the button when it shows only an icon", () => {
  render(
    <ChakraProvider value={defaultSystem}>
      <QrCodeModal asset={{} as AssetsType}>
        <svg aria-hidden="true" />
      </QrCodeModal>
    </ChakraProvider>,
  );

  expect(screen.getByRole("button", { name: "details.qr_code.view_qr" })).toBeTruthy();
});
