import { useCallback, useEffect, useRef, useState } from "react";
import { isAxiosError } from "axios";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useQueryClient } from "@tanstack/react-query";
import { getEcho } from "../websocket/echoClient";
import { toaster } from "../components/ui/toaster";
import BaseDialog from "../components/ui/dialogs/BaseDialog";
import { Stack, Text, Box, Table, Badge } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import importBatchesApi, {
  type ImportBatch,
  type ImportRowMessage,
} from "../api/importBatches.api";

/** Rows imported earlier are counted in one line above the table: they are not errors. */
const isError = (row: ImportRowMessage) => row.kind !== "already_imported";

/** How often an unfinished import is asked about: without live messages, and with them. */
const CHECK_MS = 3_000;
const LIVE_CHECK_MS = 15_000;
const GIVE_UP_MS = 30 * 60_000;

/** The lists an import changes, where their query keys don't follow its type. */
const QUERY_KEYS: Record<string, string[]> = {
  maintenance_tasks: ["checklists"],
  work_permits: ["work-permits", "work-permits-stats"],
  work_permit_tasks: ["work-permits", "work-permit-details"],
  spare_parts: ["parts-catalog", "machine-spare-parts"],
};
const queryKeysOf = (type: string) => QUERY_KEYS[type] ?? [type, `${type}-stats`];

/** The uuid in the answer to an upload that was queued as an import; undefined for any other. */
function startedImport(answer: unknown): string | undefined {
  return (answer as { data?: { import_batch?: { uuid?: string } } } | undefined)
    ?.data?.import_batch?.uuid;
}

export const useImportStatus = () => {
  const { t } = useTranslation();
  const { user, isAuthenticated } = useAuth();
  const userId = isAuthenticated ? user?.data?.id : undefined;
  const queryClient = useQueryClient();
  const [importErrors, setImportErrors] = useState<ImportRowMessage[]>([]);
  const [errorCount, setErrorCount] = useState(0);
  const [counts, setCounts] = useState({ created: 0, skipped: 0 });
  const [showErrorModal, setShowErrorModal] = useState(false);

  // What was last shown for each import, so a live message and a check never show it twice.
  const shown = useRef(new Map<string, string>());
  // The imports sent from this page that haven't finished, with when each one started.
  const waiting = useRef(new Map<string, number>());
  const isLive = useRef(false);

  const showBatch = useCallback(
    (batch: ImportBatch) => {
      const last = shown.current.get(batch.uuid);
      const status = batch.status === "pending" ? "processing" : batch.status;
      if (last === status || last === "completed" || last === "failed") return;
      shown.current.set(batch.uuid, status);

      const toastId = `import-${batch.uuid}`;
      const refresh = () => {
        for (const queryKey of queryKeysOf(batch.type)) {
          queryClient.invalidateQueries({ queryKey: [queryKey] });
        }
      };

      if (status === "processing") {
        toaster.create({
          id: toastId,
          title: t("import.title"),
          description: t("import.processing"),
          type: "loading",
        });
      } else if (status === "completed") {
        waiting.current.delete(batch.uuid);
        const result = batch.result;
        const alreadyImported = result?.already_imported_count ?? 0;
        if (result && result.error_count > 0) {
          setImportErrors(result.errors ?? []);
          setErrorCount(result.error_count);
          setCounts({
            created: result.created_count,
            skipped: alreadyImported,
          });
          setShowErrorModal(true);
          if (result.errors_truncated) {
            // The live message carries the first rows only; the rest come from the server.
            importBatchesApi
              .get(batch.uuid)
              .then((full) => setImportErrors(full.result?.errors ?? []))
              .catch(() => undefined);
          }
          toaster.create({
            id: toastId,
            title: t("import.completed_with_errors"),
            description: t("import.total_errors", {
              count: result.error_count,
            }),
            type: "warning",
          });
        } else {
          toaster.create({
            id: toastId,
            title: t("import.title"),
            description:
              alreadyImported > 0
                ? t("import.done_with_skipped", {
                    created: result?.created_count ?? 0,
                    skipped: alreadyImported,
                  })
                : t("import.completed"),
            type: "success",
          });
        }
        refresh();
      } else if (status === "failed") {
        waiting.current.delete(batch.uuid);
        const saved = batch.result?.created_count ?? 0;
        if (saved > 0) refresh();
        toaster.create({
          id: toastId,
          title: t("import.title"),
          description:
            saved > 0
              ? t("import.failed_partly", { created: saved })
              : t("import.failed"),
          type: "error",
        });
      }
    },
    [queryClient, t],
  );

  useEffect(() => {
    if (!userId) return;

    const channelName = `import-batches.${userId}`;
    let echo: ReturnType<typeof getEcho>;
    try {
      echo = getEcho();
    } catch {
      return; // No websocket: the checks below carry on.
    }
    const channel = echo.private(channelName);
    channel.subscribed(() => {
      isLive.current = true;
    });
    channel.error(() => {
      isLive.current = false;
    });
    channel.listen(
      ".ImportBatchUpdated",
      (payload: { import_batch: ImportBatch }) => showBatch(payload.import_batch),
    );

    return () => {
      isLive.current = false;
      channel.stopListening(".ImportBatchUpdated");
      echo.leave(channelName);
    };
  }, [userId, showBatch]);

  // The live message can be missed (its server is down, or the connection dropped), so every
  // import sent from this page is also asked about until it ends: rarely while messages arrive.
  useEffect(() => {
    if (!userId) return;

    let timer: ReturnType<typeof setTimeout> | undefined;
    let stopped = false;

    const schedule = () => {
      if (stopped || timer !== undefined || waiting.current.size === 0) return;
      timer = setTimeout(check, isLive.current ? LIVE_CHECK_MS : CHECK_MS);
    };

    const check = async () => {
      await Promise.all(
        [...waiting.current].map(async ([uuid, since]) => {
          if (Date.now() - since > GIVE_UP_MS) {
            waiting.current.delete(uuid);
            return;
          }
          try {
            const batch = await importBatchesApi.get(uuid);
            if (!stopped) showBatch(batch);
          } catch (error) {
            // Not found or not allowed won't change; anything else is asked again.
            const status = isAxiosError(error) ? error.response?.status : undefined;
            if (status === 403 || status === 404) waiting.current.delete(uuid);
          }
        }),
      );
      timer = undefined;
      schedule();
    };

    const unsubscribe = queryClient.getMutationCache().subscribe((event) => {
      if (event.type !== "updated" || event.action.type !== "success") return;
      const uuid = startedImport(event.action.data);
      if (!uuid || waiting.current.has(uuid)) return;
      waiting.current.set(uuid, Date.now());
      schedule();
    });
    schedule();

    return () => {
      stopped = true;
      clearTimeout(timer);
      unsubscribe();
    };
  }, [userId, queryClient, showBatch]);

  const importStatusModal = (
    <BaseDialog
      open={showErrorModal}
      onOpenChange={(e) => setShowErrorModal(e.open)}
      title={t("import.results_title", { count: errorCount })}
      size="lg"
    >
      <Stack gap="4">
        <Text color="fg.muted" fontSize="sm">
          {t("import.results_description")}
        </Text>
        {counts.skipped > 0 && (
          <Text fontSize="sm">{t("import.done_with_skipped", counts)}</Text>
        )}
        <Box
          maxH="400px"
          overflowY="auto"
          borderWidth="1px"
          borderRadius="md"
          bg="bg.muted"
        >
          <Table.Root size="sm" variant="line" stickyHeader>
            <Table.Header>
              <Table.Row>
                <Table.ColumnHeader width="100px">
                  {t("import.table_row")}
                </Table.ColumnHeader>
                <Table.ColumnHeader>
                  {t("import.table_error")}
                </Table.ColumnHeader>
              </Table.Row>
            </Table.Header>
            <Table.Body>
              {importErrors.filter(isError).map((err, i) => (
                <Table.Row key={i}>
                  <Table.Cell>
                    <Badge variant="outline" colorPalette="red">
                      {t("import.row", { count: err.row })}
                    </Badge>
                  </Table.Cell>
                  <Table.Cell color="fg.error" fontWeight="medium">
                    {err.message}
                  </Table.Cell>
                </Table.Row>
              ))}
            </Table.Body>
          </Table.Root>
        </Box>
      </Stack>
    </BaseDialog>
  );

  return { importStatusModal };
};
