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
import { generateRandomString } from "../utils/company.constants";
import { PiWarningDuotone } from "react-icons/pi";
import { useTranslation } from "react-i18next";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";

export default function DeleteCompanyConfermation({
  isPending,
  handleDelete,
  isOpen,
  setIsOpen,
  companyId,
  companyName,
  companyCreatedAt,
}: {
  isPending: boolean;
  handleDelete: () => void;
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  companyId: string | number;
  companyName: string;
  companyCreatedAt: string;
}) {
  const { t, i18n } = useTranslation(["companies"]);
  const [step, setStep] = useState<0 | 1>(0);
  const [verifiedString, setVerifiedString] = useState("");
  const randomString = generateRandomString(companyCreatedAt);

  return (
    <BaseDialog
      key={companyId}
      title={t("companies:delete.title")}
      description={t("companies:delete.description")}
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
            <Text fontSize="sm">
              {t("companies:delete.confirmation_message")}{" "}
              <Badge colorPalette="red" as="span" fontWeight="900" mx={1}>
                "{companyName}"
              </Badge>
              {t("companies:delete.question_mark")}
              <Card.Root
                variant={"outline"}
                mt={2}
                bg={"orange.50"}
                borderColor={"orange.200"}
              >
                <Card.Body p={2}>
                  <HStack fontSize={"xs"} gap={2}>
                    <Icon
                      as={PiWarningDuotone}
                      size={"md"}
                      color={"orange.500"}
                    />
                    {t("companies:delete.warning_message")}
                  </HStack>
                </Card.Body>
              </Card.Root>
            </Text>
            <HStack justifyContent="flex-end" gap={3}>
              <Button
                variant="outline"
                size="sm"
                onClick={() => {
                  setIsOpen(false);
                  setStep(0);
                }}
                disabled={isPending}
              >
                {t("companies:delete.cancel")}
              </Button>
              <Button
                colorPalette="red"
                variant="solid"
                size="sm"
                onClick={() => setStep(1)}
                loading={isPending}
                disabled={isPending}
              >
                {t("companies:delete.next")}
              </Button>
            </HStack>
          </VStack>
          <VStack gap={4} alignItems="stretch" width="100%">
            <Text fontSize="sm" color={"gray.600"}>
              {t("companies:delete.verify_instruction")}{" "}
              <Badge
                userSelect="all"
                colorPalette="red"
                as="span"
                fontWeight="900"
                mx={1}
              >
                {companyName}-{randomString}
              </Badge>{" "}
              {t("companies:delete.verify_instruction_suffix")}
            </Text>
            <Input
              variant="subtle"
              colorPalette={"red"}
              size={"sm"}
              placeholder={t("companies:delete.placeholder")}
              value={verifiedString}
              onChange={(e) => {
                setVerifiedString(e.target.value);
              }}
            />

            <HStack justifyContent="flex-end" gap={3}>
              <Button
                variant="outline"
                size="sm"
                onClick={() => setStep(0)}
                disabled={isPending}
              >
                {t("companies:delete.back")}
              </Button>
              <Button
                bg="red.600"
                variant="solid"
                size="sm"
                onClick={() => {
                  handleDelete();
                  if (isPending) setStep(0);
                }}
                loading={isPending}
                disabled={verifiedString != `${companyName}-${randomString}`}
              >
                {t("companies:delete.delete_btn")}
              </Button>
            </HStack>
          </VStack>
        </HStack>
      </Box>
    </BaseDialog>
  );
}
