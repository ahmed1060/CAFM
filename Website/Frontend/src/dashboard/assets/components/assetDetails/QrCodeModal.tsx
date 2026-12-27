import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import {
  Box,
  Button,
  GridItem,
  Image,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuDownload, LuPrinter, LuQrCode } from "react-icons/lu";
import { useState } from "react";
import type { AssetsType } from "../../types/assets.types";
import { useTranslation } from "react-i18next";
import { useDownloadQR } from "../../hooks/assetsMutations";

export default function QrCodeModal({
  asset,
  children,
}: {
  asset: AssetsType;
  children?: React.ReactNode;
}) {
  const { t, i18n } = useTranslation("assets");
  const currentLang = (i18n.language || "en") as "en" | "ar";
  const [open, setOpen] = useState(false);

  const { mutate: downloadQR, isPending: loadingQR } = useDownloadQR();

  const handleQrCodePrint = () => {
    if (!asset?.qr_code_url) return;
    const iframe = document.createElement("iframe");
    iframe.style.position = "fixed";
    iframe.style.right = "0";
    iframe.style.bottom = "0";
    iframe.style.width = "0";
    iframe.style.height = "0";
    iframe.style.border = "0";
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow?.document;
    if (doc) {
      doc.open();
      doc.write(`
        <html>
          <body style="margin: 0; display: flex; align-items: center; justify-content: center;">
            <img src="${asset.qr_code_url}" style="max-width: 100%;" onload="window.print();" />
          </body>
        </html>
      `);
      doc.close();
    }

    // Remove iframe after printing
    iframe.contentWindow?.addEventListener("afterprint", () => {
      document.body.removeChild(iframe);
    });
  };
  return (
    <>
      <Button
        variant={children ? "plain" : "outline"}
        size={children ? "md" : "sm"}
        aria-label={children ? t("details.qr_code.view_qr") : undefined}
        onClick={() => setOpen(true)}
      >
        {children ? (
          children
        ) : (
          <>
            <LuQrCode /> {t("details.qr_code.view_qr")}
          </>
        )}
      </Button>
      <BaseDialog
        open={open}
        onOpenChange={() => {
          setOpen(false);
        }}
        title={t("details.qr_code.title")}
        description={t("details.qr_code.description")}
      >
        <VStack alignItems="stretch" gap="4">
          <VStack alignItems="stretch" gap="4" bg="gray.50" p="4" rounded="lg">
            <VStack alignItems="stretch" gap="1">
              <Text fontSize="xs" color="gray.500">
                {t("details.serial_number")}
              </Text>
              <Text fontSize="sm">{asset?.serial_number}</Text>
            </VStack>
            <VStack alignItems="stretch" gap="1">
              <Text fontSize="xs" color="gray.500">
                {t("table.asset_name")}
              </Text>
              <Text fontSize="sm">
                {asset?.name?.[currentLang] || asset?.name?.en}
              </Text>
            </VStack>
            <SimpleGrid columns={2} gap="4">
              <GridItem>
                <VStack alignItems="stretch" gap="1">
                  <Text fontSize="xs" color="gray.500">
                    {t("details.category")}
                  </Text>
                  <Text fontSize="sm">
                    {asset?.category_hierarchy?.category?.name?.[currentLang] ||
                      asset?.category_hierarchy?.category?.name?.en}
                  </Text>
                </VStack>
              </GridItem>
              <GridItem>
                <VStack alignItems="stretch" gap="1">
                  <Text fontSize="xs" color="gray.500">
                    {t("details.site")}
                  </Text>
                  <Text fontSize="sm">
                    {asset?.site?.name?.[currentLang] || asset?.site?.name?.en}
                  </Text>
                </VStack>
              </GridItem>
            </SimpleGrid>
          </VStack>
          <VStack
            gap="1"
            border="2px solid {colors.gray.100}"
            borderRight="none"
            borderLeft="none"
            py="4"
          >
            <Image
              w="1/2"
              border="1px solid {colors.gray.100}"
              rounded="md"
              src={asset?.qr_code_url}
              alt="QR Code"
            />
            <Text fontSize="xs" color="gray.500">
              {t("details.qr_code.scan_mobile")}
            </Text>
          </VStack>
          <SimpleGrid columns={2} gap="4">
            <Button
              variant="outline"
              disabled={loadingQR}
              onClick={() => {
                if (asset?.id) {
                  downloadQR(asset.id);
                }
              }}
            >
              <LuDownload /> {t("details.qr_code.download")}
            </Button>
            <Button variant="outline" onClick={handleQrCodePrint}>
              <LuPrinter /> {t("details.qr_code.print")}
            </Button>
          </SimpleGrid>
          <VStack
            alignItems="stretch"
            bg="blue.50"
            color="blue.700"
            rounded="md"
            border="1px solid {colors.blue.100}"
            p="4"
            gap="1"
            fontSize="sm"
          >
            <Text fontWeight="medium">
              {t("details.qr_code.usage_instructions")}
            </Text>
            <Box>
              <Text>• {t("details.qr_code.instr1")}</Text>
              <Text>• {t("details.qr_code.instr2")}</Text>
              <Text>• {t("details.qr_code.instr3")}</Text>
            </Box>
          </VStack>
        </VStack>
      </BaseDialog>
    </>
  );
}
