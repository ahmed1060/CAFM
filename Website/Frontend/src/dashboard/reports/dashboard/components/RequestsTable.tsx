import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, HStack, Table, Text } from "@chakra-ui/react";
import type { RecentActivity } from "../types/dashboard.types";
import { useTranslation } from "react-i18next";
import { timeAgo } from "@/core/utils/dateTime";

interface RequestsTableProps {
  recentActivity?: RecentActivity[];
}

export default function RequestsTable({
  recentActivity = [],
}: RequestsTableProps) {
  const { t, i18n } = useTranslation();
  return (
    <BaseCard
      title={
        <HStack justifyContent="space-between">
          <Text>{t("reports_dashboard.recent_activity.title")}</Text>
        </HStack>
      }
      overflow={"scroll"}
    >
      <Box>
        <Table.Root
          size="sm"
          fontSize={{ base: "xs", "2xl": "sm" }}
          interactive
        >
          <Table.Header>
            <Table.Row>
              <Table.ColumnHeader>
                {t("reports_dashboard.recent_activity.columns.id")}
              </Table.ColumnHeader>
              <Table.ColumnHeader>
                {t("reports_dashboard.recent_activity.columns.action")}
              </Table.ColumnHeader>
              <Table.ColumnHeader>
                {t("reports_dashboard.recent_activity.columns.title")}
              </Table.ColumnHeader>
              <Table.ColumnHeader>
                {t("reports_dashboard.recent_activity.columns.detail")}
              </Table.ColumnHeader>
              <Table.ColumnHeader textAlign="end">
                {t("reports_dashboard.recent_activity.columns.created_at")}
              </Table.ColumnHeader>
            </Table.Row>
          </Table.Header>
          <Table.Body>
            {recentActivity.map((item) => (
              <Table.Row key={item.id}>
                <Table.Cell>{item.id}</Table.Cell>
                <Table.Cell>{item.action}</Table.Cell>
                <Table.Cell>{item.title}</Table.Cell>
                <Table.Cell>
                  {item.detail ?? t("reports_dashboard.common.empty_value")}
                </Table.Cell>
                <Table.Cell textAlign="end">{timeAgo(item.created_at, i18n.language)}</Table.Cell>
              </Table.Row>
            ))}
          </Table.Body>
        </Table.Root>
      </Box>
    </BaseCard>
  );
}
