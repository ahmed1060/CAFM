import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, Text } from "@chakra-ui/react";
import type { CorrectiveRequestType } from "../../types/requests.types";
import { useTranslation } from "react-i18next";

export default function CompletionNotes({
  request,
}: {
  request: CorrectiveRequestType;
}) {
  const { t } = useTranslation("requests");
  const noteText = request?.status_history?.find(
    (item) => item.status === 6,
  )?.comments;
  return (
    <BaseCard title={t("corrective.details.completion_notes")}>
      <Box
        as="div"
        bg="gray.50"
        p={4}
        borderRadius="lg"
        border="1px solid"
        borderColor="gray.200"
      >
        <Text textTransform="capitalize" fontSize="sm">
          {noteText || "_ _ _"}
        </Text>
      </Box>
    </BaseCard>
  );
}
