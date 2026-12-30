import { formatDateTime } from "@/core/utils/dateTime";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuEye, LuPencil, LuTrash2 } from "react-icons/lu";
import { Link } from "react-router";
import type { IncidentTableProps, IncidentType } from "../types/safety.types";
import {
  severityMap,
  incidentTypeKey,
  statusMap,
  classificationMap,
} from "../utils/saftey.constants";
import { useState } from "react";
import { useDeleteIncident } from "../hooks/safetyMutations";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";

import { usePermissions } from "@/core/hooks/usePermissions";
import { Tooltip } from "@/core/components/ui/tooltip";

import { a11yLabel } from "@/core/utils/a11y";
import { enumLabel } from "@/core/utils/enumLabels";

export default function IncidentTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  tableHeadingSlot,
  onPageChange,
  onPageSizeChange,
  onSearch,
}: IncidentTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("safety");
  const currentLang = i18n.language === "ar" ? "ar" : "en";

  const [isOpen, setIsOpen] = useState(false);
  const [selectedIncident, setSelectedIncident] = useState<IncidentType | null>(
    null,
  );

  const { mutate: deleteIncident, isPending } = useDeleteIncident();

  function handleDeleteIncident() {
    if (selectedIncident) {
      deleteIncident(selectedIncident.id, {
        onSuccess: () => {
          setIsOpen(false);
          setSelectedIncident(null);
        },
      });
    }
  }

  const columns: ColumnProps<IncidentType>[] = [
    {
      id: "id",
      name: t("incidents.table.id"),
      render: (item) => (
        <Text
          fontWeight="medium"
          fontFamily="monospace"
          color="gray.800"
          fontSize="xs">
          {item.incident_number || " - - -"}
        </Text>
      ),
    },
    {
      id: "title",
      name: t("incidents.table.title"),
      render: (item) => (
        <VStack
          alignItems="start"
          gap={0.5}
          maxW={{ base: "200px", md: "280px" }}
          minW={0}>
          <Text fontWeight="medium" lineClamp={1} title={item.title} w="full">
            {item.title}
          </Text>
          {item.description ? (
            <Tooltip
              content={item.description}
              showArrow
              contentProps={{
                maxW: "350px",
                whiteSpace: "normal",
                wordBreak: "break-word",
              }}>
              <Text
                fontSize="xs"
                color="gray.500"
                lineClamp={1}
                wordBreak="break-word"
                w="full"
                cursor="pointer">
                {item.description}
              </Text>
            </Tooltip>
          ) : null}
        </VStack>
      ),
    },
    {
      id: "type",
      name: t("incidents.table.type"),
      render: (item) => {
        const typeKey = incidentTypeKey(item.type);
        return <Text>{typeKey ? t(typeKey) : String(item.type || " - - -")}</Text>;
      },
    },
    {
      id: "classification",
      name: t("incidents.table.classification"),
      render: (item) => (
        <Badge
          colorPalette={
            classificationMap[Number(item.classification)]?.color || "gray"
          }>
          {enumLabel("incident_classification", item.classification, "- - -")}
        </Badge>
      ),
    },
    {
      id: "severity",
      name: t("incidents.table.severity"),
      render: (item) => (
        <Badge colorPalette={severityMap[item.severity]?.color || "gray"}>
          {enumLabel("incident_severity", item.severity, "- - -")}
        </Badge>
      ),
    },
    {
      id: "status",
      name: t("incidents.table.status"),
      render: (item) => (
        <Badge colorPalette={statusMap[Number(item.status)]?.color || "gray"}>
          {enumLabel("incident_status", item.status, "- - -")}
        </Badge>
      ),
    },
    {
      id: "site",
      name: t("incidents.table.site"),
      render: (item) => (
        <>
          <Text>{item?.site?.name?.[currentLang] || "- - -"}</Text>
          <Text fontSize="sm" color="gray.500">
            {item?.specific_location || "- - -"}
          </Text>
        </>
      ),
    },
    {
      id: "date",
      name: t("incidents.table.date"),
      render: (item) => (
        <Text fontSize="sm">
          {formatDateTime(item.occurred_at ?? item.created_at)}
        </Text>
      ),
    },
    {
      id: "reported_by",
      name: t("incidents.table.reported_by"),
      render: (item) => <Text>{item.reported_by.full_name || "- - -"}</Text>,
    },
    {
      id: "actions",
      name: t("incidents.table.actions"),
      props: {
        textAlign: "end",
      },
      render: (item) => (
        <HStack justify="end">
          {checkPermission("incidents.view_details") && (
            <Button aria-label={a11yLabel("view")} asChild size="sm" variant="outline"><Link to={`${item.id}`}>
                <LuEye />
              </Link></Button>
          )}

          {checkPermission("incidents.edit") && (
            <Button aria-label={a11yLabel("edit")} asChild size="sm" variant="outline" colorPalette="blue"><Link to={`/safety/incidents/edit/${item.id}`}>
                <LuPencil />
              </Link></Button>
          )}

          {checkPermission("incidents.delete") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
              onClick={() => {
                setSelectedIncident(item);
                setIsOpen(true);
              }}>
              <LuTrash2 />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  return (
    <>
      <BaseDialog
        title={t("incidents.actions.delete_title")}
        description={t("incidents.actions.delete_description")}
        open={isOpen}
        onOpenChange={() => setIsOpen(false)}>
        <Text pb={4}>
          {t("incidents.actions.delete_confirm_text")}{" "}
          <Badge colorPalette={"red"}>{selectedIncident?.title}</Badge>?{" "}
          {t("incidents.actions.delete_remove_text")}
        </Text>

        <HStack justifyContent="end">
          <Button onClick={() => setIsOpen(false)} variant="outline">
            {t("incidents.actions.cancel")}
          </Button>
          <Button colorPalette="red" onClick={() => handleDeleteIncident()}>
            {isPending ? <BaseLoader /> : t("incidents.actions.delete")}
          </Button>
        </HStack>
      </BaseDialog>
      <BaseTable
        hideSearch
        isLoading={isLoading}
        columns={columns}
        items={items}
        length={total}
        tableHeadingSlot={tableHeadingSlot}
        pageSize={pageSize}
        page={page}
        onPageChange={onPageChange}
        onChangePageSize={onPageSizeChange}
        onSearch={onSearch}
      />
    </>
  );
}
