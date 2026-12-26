import { formatDateTime } from "@/core/utils/dateTime";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Heading, Table, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { CorrectiveRequestType } from "../../types/requests.types";

interface SparePartsSectionProps {
  request?: CorrectiveRequestType;
}

export const SparePartsSection = ({ request }: SparePartsSectionProps) => {
  const { t } = useTranslation("requests");

  return (
    <BaseCard>
      <VStack alignItems="stretch" gap={6}>
        <Heading size="md">{t("corrective.details.spare_parts.title")}</Heading>
        {request?.sparePartsRequests &&
        request.sparePartsRequests.length > 0 ? (
          <Table.Root size="sm" variant="outline">
            <Table.Header>
              <Table.Row>
                <Table.ColumnHeader>
                  {t("corrective.details.spare_parts.part_name")}
                </Table.ColumnHeader>
                <Table.ColumnHeader>
                  {t("corrective.details.spare_parts.quantity")}
                </Table.ColumnHeader>
                <Table.ColumnHeader>
                  {t("corrective.details.spare_parts.requested_by")}
                </Table.ColumnHeader>
                <Table.ColumnHeader>
                  {t("corrective.details.spare_parts.requested_at")}
                </Table.ColumnHeader>
              </Table.Row>
            </Table.Header>
            <Table.Body>
              {request.sparePartsRequests.map((part) => (
                <Table.Row key={part.id}>
                  <Table.Cell fontWeight="medium">{part.part_name}</Table.Cell>
                  <Table.Cell>{part.quantity}</Table.Cell>
                  <Table.Cell>{part.requestedByUser?.full_name}</Table.Cell>
                  <Table.Cell>
                    {formatDateTime(part.created_at, "YYYY-MM-DD")}
                  </Table.Cell>
                </Table.Row>
              ))}
            </Table.Body>
          </Table.Root>
        ) : (
          <Text color="gray.500" textAlign="center" py={4}>
            {t("corrective.details.spare_parts.no_requests")}
          </Text>
        )}
      </VStack>
    </BaseCard>
  );
};
