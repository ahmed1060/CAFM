import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuEye, LuPencil, LuTrash2 } from "react-icons/lu";
import { Link } from "react-router";
import type { ChecklistType } from "../types/ppms.types";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useState } from "react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useDeletePPMChecklist } from "../hooks/ppmsMutations";
import { checklistSiteNames, checklistSitesLabel } from "../utils/checklistSites";

interface ChecklistTableProps {
  items: ChecklistType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  tableHeadingSlot?: React.ReactNode;
}

import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";

export default function ChecklistTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  tableHeadingSlot,
  onPageChange,
  onPageSizeChange,
  onSearch,
}: ChecklistTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("ppms");

  const currentLang = i18n.language as "en" | "ar";

  const [isOpen, setIsOpen] = useState(false);
  const [selectedChecklist, setSelectedChecklist] =
    useState<ChecklistType | null>(null);

  const { mutate: deleteChecklist, isPending } = useDeletePPMChecklist();

  function handleDeleteCheckList() {
    if (selectedChecklist) {
      deleteChecklist(selectedChecklist.id, {
        onSuccess: () => {
          setIsOpen(false);
          setSelectedChecklist(null);
        },
      });
    }
  }
  const columns: ColumnProps<ChecklistType>[] = [
    {
      id: "name",
      name: t("checklist_table.checklist_name"),
      render: (item) => (
        <Text fontWeight="semibold" textTransform="capitalize">
          {item.name[currentLang] || "- - -"}
        </Text>
      ),
    },
    {
      id: "category",
      name: t("checklist_table.category"),
      render: (item) => (
        <Badge
          colorPalette={item.category?.name[currentLang] ? "blue" : "gray"}>
          <Text textAlign="center">
            {item.category?.name[currentLang] || "- - -"}
          </Text>
        </Badge>
      ),
    },
    {
      id: "asset_name",
      name: t("checklist_table.asset_name"),
      render: (item) => (
        <Text>{item.asset?.name?.[currentLang] || "- - - "}</Text>
      ),
    },
    {
      id: "sites",
      name: t("checklist_table.sites"),
      render: (item) => (
        <Text title={checklistSiteNames(item.sites, currentLang).join(", ")}>
          {checklistSitesLabel(item.sites, currentLang) || "- - -"}
        </Text>
      ),
    },
    {
      id: "frequency",
      name: t("checklist_table.frequency"),
      render: (item) => (
        <Badge variant="outline">
          {t(`frequencies.${item.frequency}`) || "- - -"}
        </Badge>
      ),
    },
    {
      id: "duration",
      name: t("checklist_table.duration"),
      render: (item) => <Text>{item.duration || "- - -"}</Text>,
    },
    {
      id: "tasks",
      name: t("checklist_table.tasks"),
      render: (item) => <Text>{item.tasks_count || "- - -"}</Text>,
    },
    {
      id: "actions",
      name: t("checklist_table.actions"),
      props: {
        textAlign: "end",
      },
      render: (item) => (
        <HStack justify="end">
          {checkPermission("ppm.view_details") && (
            <Button aria-label={a11yLabel("view")} asChild size="sm" variant="outline"><Link to={`${item.id}`}>
                <LuEye />
              </Link></Button>
          )}
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("edit")} asChild size="sm" variant="outline" colorPalette="blue"><Link to={`edit/${item.id}`}>
                <LuPencil />
              </Link></Button>
          )}
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
              onClick={() => {
                setSelectedChecklist(item);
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
        title={t("delete_dialog.title")}
        description={t("delete_dialog.description")}
        open={isOpen}
        onOpenChange={() => setIsOpen(false)}>
        <Text pb={4}>
          {t("delete_dialog.confirmation_text")}{" "}
          <Badge colorPalette={"red"}>
            {selectedChecklist?.name[currentLang]}
          </Badge>
          ? {t("delete_dialog.remove_message")}
        </Text>

        <HStack justifyContent="end">
          <Button onClick={() => setIsOpen(false)} variant="outline">
            {t("actions.cancel")}
          </Button>
          <Button colorPalette="red" onClick={() => handleDeleteCheckList()}>
            {isPending ? <BaseLoader /> : t("actions.delete")}
          </Button>
        </HStack>
      </BaseDialog>
      <BaseTable
        hideSearch
        isLoading={isLoading}
        columns={columns}
        items={items}
        length={total}
        pageSize={pageSize}
        tableHeadingSlot={tableHeadingSlot}
        page={page}
        onPageChange={onPageChange}
        onChangePageSize={onPageSizeChange}
        onSearch={onSearch}
        searchProps={{
          placeholder: t("filters.search_checklists"),
        }}
      />
    </>
  );
}
