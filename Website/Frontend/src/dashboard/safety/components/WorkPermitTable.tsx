import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuEye, LuTrash2, LuPencil } from "react-icons/lu";
import { Link } from "react-router";
import type {
  WorkPermitTableProps,
  WorkPermitType,
} from "../types/safety.types";
import { useState } from "react";
import { useDeleteWorkPermit } from "../hooks/safetyMutations";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Tooltip } from "@/core/components/ui/tooltip";
import { a11yLabel } from "@/core/utils/a11y";
import { safetyCategoryOptions } from "../utils/saftey.constants";
import PermitTypeBadge from "./PermitTypeBadge";

export default function WorkPermitTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  tableHeadingSlot,
  onPageChange,
  onPageSizeChange,
  onSearch,
}: WorkPermitTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("safety");
  const currentLang = i18n.language as "en" | "ar";
  const [isOpen, setIsOpen] = useState(false);
  const [selectedWorkPermit, setSelectedWorkPermit] =
    useState<WorkPermitType | null>(null);

  const { mutate: deleteWorkPermit, isPending } = useDeleteWorkPermit();

  function handleDeleteWorkPermit() {
    if (selectedWorkPermit) {
      deleteWorkPermit(selectedWorkPermit.id, {
        onSuccess: () => {
          setIsOpen(false);
          setSelectedWorkPermit(null);
        },
      });
    }
  }

  const columns: ColumnProps<WorkPermitType>[] = [
    {
      id: "permit_number",
      name: t("work_permit.table.checklist_no"),
      render: (item) => (
        <Text fontFamily="monospace" fontWeight="semibold" color="gray.900">
          {item.checklist_number}
        </Text>
      ),
    },
    {
      id: "name",
      name: t("work_permit.table.name"),
      render: (item) => (
        <VStack alignItems="start" gap={0.5} maxW={{ base: "200px", md: "280px" }} minW={0}>
          <Text fontWeight="medium" lineClamp={1} title={item.name} w="full">
            {item.name}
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
      id: "permit_type",
      name: t("work_permit.permit_type.label"),
      render: (item) => <PermitTypeBadge permit={item} />,
    },
    {
      id: "category",
      name: t("work_permit.table.category"),
      render: (item) => {
        const categoryName = safetyCategoryOptions.find((option) => option.value === item.category_id)?.label;
        return (
          <Badge variant="outline" colorPalette={"gray"}>
            {categoryName ? t(`work_permit.filters.categories.${categoryName}`) : item.category}
          </Badge>
        );
      },
    },
    {
      id: "site",
      name: t("work_permit.table.site"),
      render: (item) =>
        item.site ? (
          <Text lineClamp={1}>
            {item.site.name?.[currentLang] || item.site.name?.en}
          </Text>
        ) : (
          <Badge variant="subtle" colorPalette="blue">
            {t("work_permit.table.all_sites")}
          </Badge>
        ),
    },
    {
      id: "items_count",
      name: t("work_permit.table.items"),
      render: (item) => <Text textAlign="center">{item.tasks.length}</Text>,
    },
    {
      id: "mandatory",
      name: t("work_permit.table.mandatory"),
      render: (item) => (
        <HStack justify="center">
          <Badge colorPalette={item.mandatory ? "red" : "gray"}>
            {item.mandatory
              ? t("work_permit.table.yes")
              : t("work_permit.table.no")}
          </Badge>
        </HStack>
      ),
    },
    {
      id: "linked_assets",
      name: t("work_permit.table.linked_assets"),
      render: (item) => <Text textAlign="center">{item.assets_count}</Text>,
    },
    {
      id: "last_update",
      name: t("work_permit.table.last_update"),
      render: (item) => (
        <Text>{new Date(item.updated_at).toLocaleDateString()}</Text>
      ),
    },
    {
      id: "actions",
      name: t("work_permit.table.actions"),
      props: {
        textAlign: "center",
      },
      render: (item) => (
        <HStack justify="center">
          {checkPermission("work_permits.view_details") && (
            <Button aria-label={a11yLabel("view")} asChild size="sm" variant="outline"><Link to={`/safety/work-permits/${item.id}`}>
                <LuEye />
              </Link></Button>
          )}

          {checkPermission("work_permits.edit") && (
            <Button aria-label={a11yLabel("edit")} asChild size="sm" variant="outline" colorPalette="blue"><Link to={`/safety/work-permits/edit/${item.id}`}>
                <LuPencil />
              </Link></Button>
          )}

          {checkPermission("work_permits.delete") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
              onClick={() => {
                setSelectedWorkPermit(item);
                setIsOpen(true);
              }}>
              <LuTrash2 />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  const { t: tCommon } = useTranslation("translation");

  return (
    <>
      <BaseDialog
        title={t("work_permit.actions.delete_title")}
        description={t("work_permit.actions.delete_description")}
        open={isOpen}
        onOpenChange={() => setIsOpen(false)}>
        <Text pb={4}>
          {t("work_permit.actions.delete_confirm_text")}{" "}
          <Badge colorPalette={"red"}>{selectedWorkPermit?.name}</Badge>?{" "}
          {t("work_permit.actions.delete_remove_text")}
        </Text>

        <HStack justifyContent="end">
          <Button onClick={() => setIsOpen(false)} variant="outline">
            {tCommon("actions.cancel")}
          </Button>
          <Button colorPalette="red" onClick={() => handleDeleteWorkPermit()}>
            {isPending ? <BaseLoader /> : tCommon("actions.delete")}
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
