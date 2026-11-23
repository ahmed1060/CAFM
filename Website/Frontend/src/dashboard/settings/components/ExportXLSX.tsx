import { useTranslation } from "react-i18next";
import {
  Badge,
  Box,
  CloseButton,
  HStack,
  Spinner,
  Text,
} from "@chakra-ui/react";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { useExportFullDataAsync } from "../hooks/settingsMutations";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { LuClock, LuFileSpreadsheet } from "react-icons/lu";

export default function ExportXLSX() {
  const { t } = useTranslation("settings");
  const { user } = useAuth();
  const isSuperAdmin = user?.data?.role === "super_admin";
  const formattedDate = new Date().toISOString().split("T")[0];

  const {
    startExport,
    cancelExport,
    isExporting,
    isDownloading,
    progress,
    rowsWritten,
    estimatedTime,
  } = useExportFullDataAsync({
    defaultFileName: `sites_export_full_${formattedDate}.xlsx`,
    estimatedTime: "30 min",
    maxPollDurationMs: 30 * 60 * 1000, // 30 minutes
  });

  if (!isSuperAdmin) {
    return null;
  }

  if (!isExporting) {
    return (
      <ExportButton
        onExport={() => startExport()}
        label={t("actions.export_bulk_data", "Export Bulk Data")}
      />
    );
  }

  const percent = Math.min(Math.max(progress?.percent ?? 0, 0), 100);
  const currentSheet = progress?.current_sheet;
  const sheetIndex = progress?.sheet_index;
  const sheetTotal = progress?.sheet_total;

  return (
    <Box
      minW={{ base: "260px", sm: "320px", md: "380px" }}
      p={3}
      bg="bg.surface"
      border="1px solid"
      borderColor="border.subtle"
      borderRadius="lg"
      shadow="xs"
    >
      {/* Top Header: Current Sheet Name / Title + Percent Badge */}
      <HStack justify="space-between" mb={1.5} align="center">
        <HStack gap={2} overflow="hidden">
          <Spinner size="xs" color="blue.500" />
          <Text fontSize="xs" fontWeight="bold" truncate maxW="190px">
            {isDownloading
              ? t("export.downloading", "Downloading export...")
              : currentSheet ||
                t("actions.processing_export", "Processing export...")}
          </Text>
          {sheetIndex !== undefined && sheetTotal !== undefined && (
            <Badge size="xs" colorPalette="blue" variant="subtle">
              {sheetIndex}/{sheetTotal}
            </Badge>
          )}
        </HStack>
        <Badge
          size="sm"
          colorPalette={percent >= 100 ? "green" : "blue"}
          variant="solid"
          fontWeight="bold"
        >
          {`${Math.round(percent)}%`}
        </Badge>
      </HStack>

      {/* Progress Bar Track and Animated Indicator */}
      <Box
        w="full"
        h="2"
        bg="gray.100"
        _dark={{ bg: "gray.700" }}
        borderRadius="full"
        overflow="hidden"
        mb={2}
      >
        <Box
          h="full"
          bg={percent >= 100 ? "green.500" : "blue.500"}
          borderRadius="full"
          w={`${percent}%`}
          transition="width 0.4s ease"
        />
      </Box>

      {/* Bottom Row: Rows Written + Est. Time (30 min) + Cancel */}
      <HStack justify="space-between" fontSize="2xs" color="fg.muted">
        <HStack gap={1} overflow="hidden">
          <LuFileSpreadsheet />
          <Text truncate>
            {typeof rowsWritten === "number" && rowsWritten > 0
              ? `${rowsWritten.toLocaleString()} ${t("export.rows", "rows written")}`
              : t("actions.preparing_export", "Preparing export...")}
          </Text>
        </HStack>

        <HStack gap={2} flexShrink={0}>
          <HStack gap={1}>
            <LuClock />
            <Text fontWeight="medium">
              {t("export.estimated_time", "Est. time: ~{{time}}", {
                time: estimatedTime,
              })}
            </Text>
          </HStack>
          <CloseButton
            size="2xs"
            onClick={cancelExport}
            title={t("export.cancel", "Cancel export")}
          />
        </HStack>
      </HStack>
    </Box>
  );
}
