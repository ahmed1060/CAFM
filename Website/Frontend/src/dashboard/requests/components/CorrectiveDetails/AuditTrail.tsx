import { useRoleLabel } from "@/core/hooks/useRoleLabel";
import {
  Badge,
  Blockquote,
  HStack,
  Icon,
  Text,
  VStack,
} from "@chakra-ui/react";
import type { CorrectiveRequestType } from "../../types/requests.types";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { FaCircle } from "react-icons/fa";
import moment from "moment";
import { useTranslation } from "react-i18next";
import { VirtualizedList } from "@/core/utils/VirtualizedList";

export default function AuditTrail({
  request,
}: {
  request: CorrectiveRequestType;
}) {
  const { t } = useTranslation("requests");
  const roleLabel = useRoleLabel();
  const mockAuditTrail = request?.system_logs;

  return (
    <BaseCard
      m={0}
      p={0}
      title={t("corrective.details.audit_trail")}
      titleProps={{
        fontWeight: "medium",
        mb: 4,
      }}>
      <VirtualizedList
        height={400}
        itemHeight={15}
        items={mockAuditTrail || []}
        renderItem={(item) => (
          <HStack
            justify="space-between"
            key={item.id}
            direction="row"
            width="full">
            <Blockquote.Root
              colorPalette={
                item.performed_by.name === "system" ? "blue" : "green"
              }
              p={2}>
              <HStack alignItems="start">
                <Icon
                  as={FaCircle}
                  size="xs"
                  mt={1}
                  color={
                    item.performed_by.role !== "super_admin" ? "blue" : "green"
                  }
                />
                <VStack alignItems="start" gap={0}>
                  <Text fontWeight="medium" fontSize="md">
                    {item.title || "N/A"}
                  </Text>

                  <Text color="gray.500" fontSize="xs">
                    {moment(item.created_at || "").format(
                      "YYYY-MM-DD HH:mm:ss",
                    )}
                  </Text>

                  <Text fontSize="sm" fontWeight="semibold">
                    {item.description}
                  </Text>
                  <Text color="gray.500" fontSize="xs">
                    {t("corrective.details.by")} {item.performed_by.name || "N/A"}
                  </Text>
                </VStack>
              </HStack>
            </Blockquote.Root>

            <Badge
              colorPalette={
                item.performed_by.role !== "super_admin" ? "blue" : "green"
              }>
              {roleLabel(item.performed_by.role)}
            </Badge>
          </HStack>
        )}
      />
    </BaseCard>
  );
}
