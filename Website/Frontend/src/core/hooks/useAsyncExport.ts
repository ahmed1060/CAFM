import i18n from "@/core/lib/i18n";
import { useState, useRef, useEffect, useCallback } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import type { AxiosResponse } from "axios";
import { toaster } from "@/core/components/ui/toaster";
import exportsApi from "@/core/api/exports.api";
import { getEcho } from "@/core/websocket/echoClient";
import type {
  ExportBatch,
  ExportInitiateResponse,
  ExportProgress,
  ExportStatus,
} from "@/core/types/export.types";

export interface UseAsyncExportOptions<TParams = any> {
  /**
   * The function that requests the export from the backend.
   */
  exportFn: (params?: TParams) => Promise<AxiosResponse<ExportInitiateResponse>>;
  /**
   * Default filename or filename generator if not present in Content-Disposition or download_filename.
   */
  defaultFileName?: string | (() => string);
  /**
   * Polling interval in milliseconds while live updates are not available (default: 2000 ms).
   */
  pollIntervalMs?: number;
  /**
   * Polling interval in milliseconds while the export's progress arrives over Reverb
   * (default: 15000 ms). The rare check only catches an update the socket missed.
   */
  livePollIntervalMs?: number;
  /**
   * Maximum allowed polling duration in milliseconds before timing out (default: 1,800,000 ms = 30 minutes).
   */
  maxPollDurationMs?: number;
  /**
   * User-facing estimated time text (default: "30 min").
   */
  estimatedTime?: string;
  /**
   * Optional message to display while preparing export.
   */
  preparingMessage?: string;
  /**
   * Optional message to display when download is triggered.
   */
  successMessage?: string;
  /**
   * Callbacks for lifecycle events.
   */
  onSuccess?: (filename: string) => void;
  onError?: (error: unknown) => void;
}

/**
 * Extracts the filename from Content-Disposition header with support for UTF-8 encoded names.
 */
export function extractFilename(
  contentDisposition?: string,
  fallback: string = "export.xlsx",
): string {
  if (!contentDisposition) return fallback;

  // RFC 5987 / RFC 6266 utf-8 encoded filename (filename*=UTF-8''...)
  const utf8Match = contentDisposition.match(/filename\*=UTF-8''([^;]+)/i);
  if (utf8Match && utf8Match[1]) {
    try {
      return decodeURIComponent(utf8Match[1].trim());
    } catch {
      return utf8Match[1].trim();
    }
  }

  // Standard filename="..." or filename=...
  const standardMatch = contentDisposition.match(
    /filename=(?:"([^"]+)"|([^;\n]+))/i,
  );
  if (standardMatch) {
    const raw = standardMatch[1] || standardMatch[2];
    if (raw) {
      return raw.trim().replace(/^["']|["']$/g, "");
    }
  }

  return fallback;
}

/**
 * Normalizes different response envelope formats to extract the ExportBatch object.
 */
export function extractExportBatch(data: any): ExportBatch | null {
  if (!data) return null;
  if (data.export_batch && typeof data.export_batch === "object") {
    return data.export_batch;
  }
  if (data.data?.export_batch && typeof data.data.export_batch === "object") {
    return data.data.export_batch;
  }
  if (
    data.data &&
    typeof data.data === "object" &&
    (data.data.status || data.data.uuid)
  ) {
    return data.data;
  }
  if (data.status || data.uuid) {
    return data as ExportBatch;
  }
  return null;
}

export function useAsyncExport<TParams = any>({
  exportFn,
  defaultFileName = "export.xlsx",
  pollIntervalMs = 2000,
  livePollIntervalMs = 15000,
  maxPollDurationMs = 1800000, // 30 minutes
  estimatedTime = "30 min",
  preparingMessage = "Preparing your export...",
  successMessage = "Export downloaded successfully.",
  onSuccess,
  onError,
}: UseAsyncExportOptions<TParams>) {
  const [activeUuid, setActiveUuid] = useState<string | null>(null);
  const [statusUrl, setStatusUrl] = useState<string | null>(null);
  const [downloadUrl, setDownloadUrl] = useState<string | null>(null);
  const [exportStatus, setExportStatus] = useState<ExportStatus | "idle">("idle");
  const [isDownloading, setIsDownloading] = useState(false);
  // True while the export's private channel is subscribed (PERF-FE-06).
  const [liveUpdates, setLiveUpdates] = useState(false);
  const queryClient = useQueryClient();

  // Real-time progress and batch metrics from server response
  const [progress, setProgress] = useState<ExportProgress | null>(null);
  const [rowsWritten, setRowsWritten] = useState<number | null>(null);
  const [currentBatch, setCurrentBatch] = useState<ExportBatch | null>(null);

  const pollStartTimeRef = useRef<number | null>(null);
  const timeoutTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const hasTriggeredDownloadRef = useRef(false);

  // Clear timeout timer helper
  const clearTimer = useCallback(() => {
    if (timeoutTimerRef.current) {
      clearTimeout(timeoutTimerRef.current);
      timeoutTimerRef.current = null;
    }
  }, []);

  // Reset internal states back to idle
  const resetState = useCallback(() => {
    clearTimer();
    setActiveUuid(null);
    setStatusUrl(null);
    setDownloadUrl(null);
    setExportStatus("idle");
    setIsDownloading(false);
    setProgress(null);
    setRowsWritten(null);
    setCurrentBatch(null);
    pollStartTimeRef.current = null;
    hasTriggeredDownloadRef.current = false;
  }, [clearTimer]);

  // Clean up on component unmount
  useEffect(() => {
    return () => {
      clearTimer();
    };
  }, [clearTimer]);

  // Download executor
  const triggerDownload = useCallback(
    async (
      urlToDownload?: string,
      uuid?: string,
      serverFilename?: string | null,
    ) => {
      if (hasTriggeredDownloadRef.current) return;
      hasTriggeredDownloadRef.current = true;
      setIsDownloading(true);

      try {
        const response = await exportsApi.downloadExport(
          urlToDownload || undefined,
          uuid || undefined,
        );

        const disposition =
          response.headers["content-disposition"] ||
          response.headers["Content-Disposition"];
        const fallback =
          serverFilename ||
          (typeof defaultFileName === "function"
            ? defaultFileName()
            : defaultFileName);
        const filename = extractFilename(disposition, fallback);

        const contentType = response.headers["content-type"];
        const blob = new Blob([response.data], {
          type:
            typeof contentType === "string" && contentType
              ? contentType
              : "application/octet-stream",
        });
        const blobUrl = window.URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = blobUrl;
        link.setAttribute("download", filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(blobUrl);

        toaster.create({
          title: i18n.t("toast.success"),
          description: successMessage,
          type: "success",
        });

        onSuccess?.(filename);
      } catch (err: any) {
        toaster.create({
          title: i18n.t("toast.error"),
          description:
            err?.response?.data?.message ||
            i18n.t("list_export.download_failed"),
          type: "error",
        });
        onError?.(err);
      } finally {
        resetState();
      }
    },
    [defaultFileName, successMessage, onSuccess, onError, resetState],
  );

  // Timeout handler (triggered after maxPollDurationMs, e.g. 30 minutes)
  const handleTimeout = useCallback(() => {
    toaster.create({
      title: i18n.t("toast.error"),
      description: i18n.t("list_export.timeout"),
      type: "error",
    });
    onError?.(new Error("Export processing timed out"));
    resetState();
  }, [estimatedTime, onError, resetState]);

  // Mutation to initiate export request
  const initiateMutation = useMutation({
    mutationFn: exportFn,
    onSuccess: (response) => {
      const batch = extractExportBatch(response?.data);

      if (!batch?.uuid) {
        toaster.create({
          title: i18n.t("toast.error"),
          description: i18n.t("list_export.failed"),
          type: "error",
        });
        resetState();
        return;
      }

      setCurrentBatch(batch);
      if (batch.progress) {
        setProgress(batch.progress);
      }
      if (typeof batch.rows_written === "number") {
        setRowsWritten(batch.rows_written);
      }

      const initialStatus = batch.status || "pending";
      const resolvedStatusUrl = batch.status_url || null;
      const resolvedDownloadUrl = batch.download_url || null;

      if (initialStatus === "completed") {
        setExportStatus("completed");
        triggerDownload(
          resolvedDownloadUrl || undefined,
          batch.uuid,
          batch.download_filename,
        );
        return;
      }

      if (initialStatus === "failed") {
        setExportStatus("failed");
        toaster.create({
          title: i18n.t("toast.error"),
          description:
            batch.error || batch.message || i18n.t("list_export.failed"),
          type: "error",
        });
        onError?.(new Error(batch.error || "Export failed"));
        resetState();
        return;
      }

      // Start polling
      setActiveUuid(batch.uuid);
      setStatusUrl(resolvedStatusUrl);
      setDownloadUrl(resolvedDownloadUrl);
      setExportStatus(initialStatus);
      pollStartTimeRef.current = Date.now();
      hasTriggeredDownloadRef.current = false;

      // Arm timeout timer (30 min)
      clearTimer();
      timeoutTimerRef.current = setTimeout(handleTimeout, maxPollDurationMs);
    },
    onError: (err: any) => {
      if (!err?.response?.data?.message) {
        toaster.create({
          title: i18n.t("toast.error"),
          description: i18n.t("list_export.failed"),
          type: "error",
        });
      }
      onError?.(err);
      resetState();
    },
  });

  // Query to poll export status
  const isPolling =
    !!activeUuid &&
    (exportStatus === "pending" || exportStatus === "processing");

  const statusQuery = useQuery({
    queryKey: ["export-status", activeUuid],
    queryFn: async () => {
      if (!activeUuid) throw new Error("No active export UUID");
      const res = await exportsApi.getStatus(
        activeUuid,
        statusUrl || undefined,
      );
      return res.data;
    },
    enabled: isPolling,
    refetchInterval: (query) => {
      if (!isPolling || !activeUuid) return false;

      // Check timeout inside interval calculation
      if (
        pollStartTimeRef.current &&
        Date.now() - pollStartTimeRef.current > maxPollDurationMs
      ) {
        return false;
      }

      const batch = extractExportBatch(query.state.data);
      if (batch?.status === "completed" || batch?.status === "failed") {
        return false;
      }

      return liveUpdates ? livePollIntervalMs : pollIntervalMs;
    },
    // Not while the tab is hidden: it picks up again when the user comes back (PERF-FE-06).
    refetchIntervalInBackground: false,
  });

  // Progress over Reverb (PERF-FE-06): each update lands in the status query's cache, so the
  // effect below handles it exactly like a polled answer. Polling slows down while subscribed.
  useEffect(() => {
    if (!isPolling || !activeUuid) return;

    const queryKey = ["export-status", activeUuid];
    const channelName = `export-batches.${activeUuid}`;
    let echo: ReturnType<typeof getEcho> | null = null;
    try {
      echo = getEcho();
    } catch {
      // No websocket: polling at the normal pace carries on.
    }
    if (!echo) return;
    const socket = echo;

    const channel = socket.private(channelName);
    channel.subscribed(() => {
      setLiveUpdates(true);
      // Catch an update sent before the subscription was in place.
      queryClient.invalidateQueries({ queryKey });
    });
    channel.error(() => setLiveUpdates(false));
    channel.listen(".ExportBatchUpdated", (payload: unknown) => {
      // A status request still on its way would land after this update and undo it.
      void queryClient.cancelQueries({ queryKey });
      queryClient.setQueryData(queryKey, payload);
    });

    return () => {
      channel.stopListening(".ExportBatchUpdated");
      socket.leave(channelName);
      setLiveUpdates(false);
    };
  }, [isPolling, activeUuid, queryClient]);

  // Watch status query results
  useEffect(() => {
    if (!isPolling || !activeUuid) return;

    // Check polling error
    if (statusQuery.isError) {
      const err = statusQuery.error as any;
      toaster.create({
        title: i18n.t("toast.error"),
        description:
          err?.response?.data?.message ||
          i18n.t("list_export.status_failed"),
        type: "error",
      });
      onError?.(statusQuery.error);
      resetState();
      return;
    }

    if (!statusQuery.data) return;

    const batch = extractExportBatch(statusQuery.data);
    if (!batch) return;

    setCurrentBatch(batch);

    if (batch.progress) {
      setProgress(batch.progress);
    }
    if (typeof batch.rows_written === "number") {
      setRowsWritten(batch.rows_written);
    }

    if (batch.status === "completed") {
      setExportStatus("completed");
      clearTimer();
      // Set 100% progress for seamless transition
      setProgress((prev) => ({
        percent: 100,
        sheet_index: batch.progress?.sheet_total || prev?.sheet_total || prev?.sheet_index,
        sheet_total: batch.progress?.sheet_total || prev?.sheet_total,
        current_sheet: "Completed",
      }));
      const finalDownloadUrl = batch.download_url || downloadUrl || undefined;
      triggerDownload(
        finalDownloadUrl,
        batch.uuid || activeUuid,
        batch.download_filename,
      );
    } else if (batch.status === "failed") {
      setExportStatus("failed");
      clearTimer();
      toaster.create({
        title: i18n.t("toast.error"),
        description:
          batch.error ||
          batch.error_message ||
          batch.message ||
          i18n.t("list_export.failed"),
        type: "error",
      });
      onError?.(new Error(batch.error || "Export failed"));
      resetState();
    } else if (batch.status === "processing" || batch.status === "pending") {
      setExportStatus(batch.status);
      if (batch.download_url) {
        setDownloadUrl(batch.download_url);
      }
    }
  }, [
    isPolling,
    activeUuid,
    statusQuery.data,
    statusQuery.isError,
    statusQuery.error,
    downloadUrl,
    triggerDownload,
    clearTimer,
    onError,
    resetState,
  ]);

  // Overall exporting indicator
  const isExporting =
    initiateMutation.isPending || isPolling || isDownloading;

  const startExport = useCallback(
    (params?: TParams) => {
      // Prevent duplicate trigger if already running
      if (isExporting) return;

      toaster.create({
        title: i18n.t("toast.info"),
        description: preparingMessage,
        type: "info",
      });

      initiateMutation.mutate(params);
    },
    [isExporting, preparingMessage, initiateMutation],
  );

  return {
    startExport,
    cancelExport: resetState,
    isExporting,
    exportStatus,
    activeUuid,
    isInitiating: initiateMutation.isPending,
    isPolling,
    isDownloading,
    progress,
    rowsWritten,
    currentBatch,
    estimatedTime,
  };
}
export default useAsyncExport;
