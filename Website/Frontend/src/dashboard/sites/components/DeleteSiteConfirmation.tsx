import {
  Badge,
  Box,
  Button,
  Card,
  HStack,
  Icon,
  Input,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useState } from "react";
import { generateRandomString } from "../utils/sites.constants";
import { PiWarningDuotone } from "react-icons/pi";
import { useTranslation } from "react-i18next";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";

export default function DeleteSiteConfirmation({
  isPending,
  handleDelete,
  isOpen,
  setIsOpen,
  siteId,
  siteName,
  siteCreatedAt,
}: {
  isPending: boolean;
  handleDelete: () => void;
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  siteId: string | number;
  siteName: string;
  siteCreatedAt: string;
}) {
  const { t, i18n } = useTranslation(["sites"]);
  const [step, setStep] = useState<0 | 1>(0);
  const [verifiedString, setVerifiedString] = useState("");
  const randomString = generateRandomString(siteCreatedAt);

  return (
    <BaseDialog
      key={siteId}
      title={t("settings.delete_site")}
      description={t("settings.delete_description")}
      open={isOpen}
      onOpenChange={(details) => {
        setIsOpen(details.open);
        if (!details.open) {
          setStep(0);
          setVerifiedString("");
        }
      }}
    >
      <Box overflow="hidden" width="100%" position="relative">
        <HStack
          w="200%"
          h={"fit"}
          alignItems="start"
          transform={`translateX(${step === 0 ? "0%" : i18n.language === "en" ? "-50%" : "50%"})`}
          transition="transform 0.4s ease-in-out"
        >
          <VStack gap={4} alignItems="stretch" width="100%">
            <VStack gap={4} alignItems="stretch">
              <Text fontSize="sm">
                {t("settings.delete_confirm")}{" "}
                <Badge colorPalette="red" as="span" fontWeight="900" mx={1}>
                  "{siteName}"
                </Badge>
              </Text>

              <Card.Root
                variant={"outline"}
                bg={"orange.50"}
                borderColor={"orange.200"}
              >
                <Card.Body p={3}>
                  <HStack fontSize={"xs"} gap={2} alignItems="start">
                    <Icon
                      as={PiWarningDuotone}
                      boxSize={4}
                      color={"orange.500"}
                      mt={0.5}
                    />
                    <Text>{t("settings.deactivate_description")}</Text>
                  </HStack>
                </Card.Body>
              </Card.Root>
            </VStack>
            {/* step 1 */}
            <HStack justifyContent="flex-end" gap={3} pt={4}>
              <Button
                variant="outline"
                size="sm"
                onClick={() => {
                  setIsOpen(false);
                  setStep(0);
                }}
                disabled={isPending}
              >
                {t("form.cancel")}
              </Button>
              <Button
                colorPalette="red"
                variant="solid"
                size="sm"
                onClick={() => setStep(1)}
                loading={isPending}
                disabled={isPending}
              >
                {t("settings.next")}
              </Button>
            </HStack>
          </VStack>

          <VStack gap={4} alignItems="stretch" width="100%">
            <Text fontSize="sm" color={"gray.600"}>
              {t("delete_confirm.instruction")}{" "}
              <Badge
                userSelect="all"
                colorPalette="red"
                as="span"
                fontWeight="900"
                mx={1}
              >
                {siteName}-{randomString}
              </Badge>
            </Text>
            <Input
              variant="subtle"
              colorPalette={"red"}
              size={"sm"}
              placeholder={t("delete_confirm.placeholder")}
              value={verifiedString}
              onChange={(e) => {
                setVerifiedString(e.target.value);
              }}
            />
            {/*   step 2*/}
            <HStack justifyContent="flex-end" gap={3} pt={4}>
              <Button
                variant="outline"
                size="sm"
                onClick={() => setStep(0)}
                disabled={isPending}
              >
                {t("settings.back", "Back")}
              </Button>
              <Button
                bg="red.600"
                variant="solid"
                size="sm"
                onClick={() => {
                  handleDelete();
                }}
                loading={isPending}
                disabled={verifiedString !== `${siteName}-${randomString}`}
              >
                {t("settings.delete_site")}
              </Button>
            </HStack>
          </VStack>
        </HStack>
      </Box>
    </BaseDialog>
  );
}
