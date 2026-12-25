import { useState, useEffect } from "react";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useQueryClient } from "@tanstack/react-query";
import { getEcho } from "../websocket/echoClient";
import { toaster } from "../components/ui/toaster";
import BaseDialog from "../components/ui/dialogs/BaseDialog";
import { Stack, Text, Box, Table, Badge } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import importBatchesApi, {
  type ImportResult,
  type ImportRowMessage,
} from "../api/importBatches.api";

/** Rows imported earlier are counted in one line above the table: they are not errors. */
const isError = (row: ImportRowMessage) => row.kind !== "already_imported";

export const useImportStatus = () => {
  const { t, i18n } = useTranslation();
  const { user, isAuthenticated } = useAuth();
  const queryClient = useQueryClient();
  const [importErrors, setImportErrors] = useState<ImportRowMessage[]>([]);
  const [errorCount, setErrorCount] = useState(0);
  const [counts, setCounts] = useState({ created: 0, skipped: 0 });
  const [showErrorModal, setShowErrorModal] = useState(false);

  useEffect(() => {
    if (!isAuthenticated || !user) return;

    const channelName = `import-batches.${user?.data?.id}`;
    const echo = getEcho();
    const channel = echo.private(channelName);

    channel.listen(".ImportBatchUpdated", (payload: any) => {
      const toastId = `import-${payload.import_batch.id}`;

      const localizedMessage =
        payload?.message_i18n?.[i18n.language] || payload?.message;

      if (payload.import_batch.status === "processing") {
        toaster.create({
          id: toastId,
          title: t("import.title"),
          description: localizedMessage,
          type: "loading",
        });
      } else if (payload.import_batch.status === "completed") {
        const result: ImportResult | undefined = payload.import_batch.result;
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
              .get(payload.import_batch.uuid)
              .then((batch) => setImportErrors(batch.result?.errors ?? []))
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
                : localizedMessage,
            type: "success",
          });
        }

        // Invalidate relevant queries
        queryClient.invalidateQueries({
          queryKey: [payload.import_batch.type],
        });
        queryClient.invalidateQueries({
          queryKey: [payload.import_batch.type + "-stats"],
        });
      } else if (payload.import_batch.status === "failed") {
        const saved = payload.import_batch.result?.created_count ?? 0;
        if (saved > 0) {
          queryClient.invalidateQueries({
            queryKey: [payload.import_batch.type],
          });
        }
        toaster.create({
          id: toastId,
          title: t("import.title"),
          description:
            saved > 0
              ? t("import.failed_partly", { created: saved })
              : localizedMessage,
          type: "error",
        });
      }
    });

    return () => {
      channel.stopListening(".ImportBatchUpdated");
      echo.leave(channelName);
    };
  }, [user, isAuthenticated, queryClient, t, i18n]);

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
