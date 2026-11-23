import { VStack, Text, Button, Icon } from "@chakra-ui/react";
import { LuCircleCheck } from "react-icons/lu";
import { useTranslation } from "react-i18next";

interface ImportSuccessScreenProps {
  onDone: () => void;
}

export default function ImportSuccessScreen({ onDone }: ImportSuccessScreenProps) {
  const { t } = useTranslation();
  return (
    <VStack py="8" gap="6" textAlign="center">
      <Icon as={LuCircleCheck} color="green.500" fontSize="6xl" />
      <VStack gap="2">
        <Text fontWeight="bold" fontSize="xl">
          {t("import.success_title") || "Import Started"}
        </Text>
        <Text color="fg.muted">
          {t("import.success_description") || "We will notify you after importing."}
        </Text>
      </VStack>
      <Button colorPalette="brand" onClick={onDone} width="full">
        {t("actions.done") || "Done"}
      </Button>
    </VStack>
  );
}
