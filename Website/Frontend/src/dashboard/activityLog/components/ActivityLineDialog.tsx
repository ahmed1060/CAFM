import { Badge, Box, SimpleGrid, Table, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { formatDateTime } from "@/core/utils/dateTime";
import type { ActivityChange, ActivityLine } from "../types";
import { performer, siteName } from "../utils";

interface ActivityLineDialogProps {
  line: ActivityLine | null;
  onClose: () => void;
}

function Value({ value }: { value: ActivityChange["from"] }) {
  if (value === null || value === "" || (Array.isArray(value) && !value.length)) {
    return <Text color="fg.muted">—</Text>;
  }
  return (
    <Text dir="auto" whiteSpace="pre-wrap" wordBreak="break-word">
      {Array.isArray(value) ? value.join("\n") : formatDateTime(value)}
    </Text>
  );
}

/** Everything one line holds: who, when, from where, and each value before and after. */
export default function ActivityLineDialog({ line, onClose }: ActivityLineDialogProps) {
  const { t, i18n } = useTranslation("activity_log");
  if (!line) return null;

  const facts: [string, string | null][] = [
    [t("table.person"), performer(line, t)],
    [t("table.date"), formatDateTime(line.created_at, "YYYY-MM-DD HH:mm:ss")],
    [t("table.record"), [line.subject.type_label, line.subject.name].filter(Boolean).join(": ")],
    [t("filters.site"), siteName(line, i18n.language)],
    [t("filters.company"), line.company_name],
    [t("details.ip_address"), line.ip_address],
  ];

  return (
    <BaseDialog
      open
      size="lg"
      title={line.title}
      onOpenChange={(details) => {
        if (!details.open) onClose();
      }}>
      <VStack align="stretch" gap={5} pb={4}>
        <SimpleGrid columns={{ base: 1, sm: 2 }} gap={3}>
          {facts
            .filter(([, value]) => value)
            .map(([label, value]) => (
              <Box key={label} minW={0}>
                <Text fontSize="xs" color="fg.muted">
                  {label}
                </Text>
                <Text dir="auto" wordBreak="break-word">
                  {value}
                </Text>
              </Box>
            ))}
        </SimpleGrid>

        {line.changes.length ? (
          <Table.ScrollArea>
            <Table.Root size="sm" variant="outline">
              <Table.Header>
                <Table.Row>
                  <Table.ColumnHeader>{t("details.field")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("details.before")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("details.after")}</Table.ColumnHeader>
                </Table.Row>
              </Table.Header>
              <Table.Body>
                {line.changes.map((change) => (
                  <Table.Row key={change.field}>
                    <Table.Cell verticalAlign="top" fontWeight="medium">
                      {change.label}
                    </Table.Cell>
                    <Table.Cell verticalAlign="top">
                      <Value value={change.from} />
                    </Table.Cell>
                    <Table.Cell verticalAlign="top">
                      <Value value={change.to} />
                    </Table.Cell>
                  </Table.Row>
                ))}
              </Table.Body>
            </Table.Root>
          </Table.ScrollArea>
        ) : (
          <Badge alignSelf="start" variant="subtle">
            {t("details.no_values")}
          </Badge>
        )}
      </VStack>
    </BaseDialog>
  );
}
