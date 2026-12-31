import { useState } from "react";
import { Box, Button, HStack, Stack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { Link } from "react-router";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { formatDateTime } from "@/core/utils/dateTime";
import { useIsSuperAdmin } from "@/dashboard/sites/hooks/archivedSites";
import { useGetActivityLog } from "../hooks/activityLogQueries";
import type { ActivityLine, LoggedRecord } from "../types";
import { performer, permissionsInWords, summary } from "../utils";
import ActivityLineDialog from "./ActivityLineDialog";

const SHOWN = 5;

interface RecordHistoryProps {
  record: LoggedRecord;
  id: string | number | undefined;
}

/** The last changes of one record, on its own page. For the super admin, like the log itself. */
export default function RecordHistory({ record, id }: RecordHistoryProps) {
  const isSuperAdmin = useIsSuperAdmin();
  if (!id || !isSuperAdmin) return null;
  return <History record={record} id={id} />;
}

function History({ record, id }: { record: LoggedRecord; id: string | number }) {
  const { t } = useTranslation("activity_log");
  const { t: tRoles } = useTranslation("roles");
  const [opened, setOpened] = useState<ActivityLine | null>(null);
  const { data, isLoading, isError, refetch } = useGetActivityLog({ record, record_id: id, per_page: SHOWN });
  const lines = (data?.data?.data ?? []).map((line) => permissionsInWords(line, tRoles));
  const total = data?.data?.meta?.total ?? 0;

  return (
    <BaseCard title={t("history.title")}>
      {isLoading ? (
        <BaseLoader />
      ) : isError ? (
        <HStack>
          <Text color="fg.error">{t("history.failed")}</Text>
          <Button size="xs" variant="outline" onClick={() => refetch()}>
            {t("history.retry")}
          </Button>
        </HStack>
      ) : lines.length === 0 ? (
        <Text fontSize="sm" color="fg.muted">
          {t("history.empty")}
        </Text>
      ) : (
        <VStack align="stretch" gap={0}>
          {lines.map((line) => (
            <Stack
              key={line.id}
              direction={{ base: "column", sm: "row" }}
              justify="space-between"
              gap={{ base: 0, sm: 4 }}
              py={2}
              borderBottomWidth="1px"
              borderColor="border.subtle">
              <Box minW={0}>
                <Button
                  variant="plain"
                  h="auto"
                  px={0}
                  color="blue.fg"
                  whiteSpace="normal"
                  textAlign="start"
                  onClick={() => setOpened(line)}>
                  {line.title}
                </Button>
                <Text dir="auto" fontSize="sm" lineClamp={2} wordBreak="break-word">
                  {summary(line, (count) => t("table.more", { count }))}
                </Text>
              </Box>
              <Box flexShrink={0} fontSize="xs" color="fg.muted" textAlign={{ sm: "end" }}>
                <Text>
                  <bdi>{performer(line, t)}</bdi>
                </Text>
                <bdi dir="ltr">{formatDateTime(line.created_at)}</bdi>
              </Box>
            </Stack>
          ))}
          {total > lines.length && (
            <Button asChild size="sm" variant="ghost" alignSelf="start" mt={2}>
              <Link to={`/activity-log?record=${record}&record_id=${id}`}>{t("history.all", { count: total })}</Link>
            </Button>
          )}
        </VStack>
      )}
      <ActivityLineDialog line={opened} onClose={() => setOpened(null)} />
    </BaseCard>
  );
}
