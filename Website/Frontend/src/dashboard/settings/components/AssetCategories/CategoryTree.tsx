import { Box, Button, HStack, Text } from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPlus } from "react-icons/lu";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetCategories } from "../../hooks/settingsQueries";
import SettingsSearch from "../SettingsSearch";
import AddCategoryDialog from "./AddCategoryDialog";
import CategoryTreeRow, { type CategoryAction } from "./CategoryTreeRow";
import DeleteCategoryDialog from "./DeleteCategoryDialog";
import EditCategoryDialog from "./EditCategoryDialog";
import { buildCategoryTree, searchCategoryTree, type CategoryLevel, type CategoryNode } from "./categoryNodes";

const kindOf = { 1: "category", 2: "subcategory", 3: "type" } as const;

/** Every asset category with its sub categories and types: search, add under a row, edit, delete. */
export default function CategoryTree() {
  const { t, i18n } = useTranslation("settings");
  const lang = i18n.language as "ar" | "en";
  const canManage = usePermissions().checkPermission("settings.manage_categories") === true;
  const [search, setSearch] = useState("");
  const [openIds, setOpenIds] = useState<Set<number>>(new Set());
  const [dialog, setDialog] = useState<{ action: CategoryAction; node: CategoryNode | null } | null>(null);

  const { data: categories, isLoading: loadingCategories } = useGetCategories({ level: 1 });
  const { data: subcategories, isLoading: loadingSubcategories } = useGetCategories({ level: 2 });
  const { data: types, isLoading: loadingTypes } = useGetCategories({ level: 3 });
  const isLoading = loadingCategories || loadingSubcategories || loadingTypes;

  const tree = useMemo(
    () => buildCategoryTree(categories, subcategories, types),
    [categories, subcategories, types],
  );
  const shown = useMemo(() => searchCategoryTree(tree, search), [tree, search]);
  const searching = search.trim() !== "";

  const toggle = (id: number) =>
    setOpenIds((current) => {
      const next = new Set(current);
      if (!next.delete(id)) next.add(id);
      return next;
    });

  const nameOf = (node: CategoryNode) => node.item.name[lang] || node.item.name.en;
  /** "HVAC › Chillers", so the dialog says where a new row goes. */
  const pathOf = (node: CategoryNode) => {
    const parent = node.level === 2 ? tree.find((top) => top.item.id === Number(node.item.parent_id)) : undefined;
    return parent ? `${nameOf(parent)} › ${nameOf(node)}` : nameOf(node);
  };

  const target = dialog?.node ?? null;
  const close = () => setDialog(null);

  return (
    <BaseCard>
      <HStack justify="space-between" gap={3} flexWrap="wrap" py={4}>
        <SettingsSearch value={search} onChange={setSearch} label={t("hierarchy.search")} />
        {canManage && (
          <Button size="sm" onClick={() => setDialog({ action: "add", node: null })}>
            <LuPlus />
            {t("actions.add_category")}
          </Button>
        )}
      </HStack>

      {isLoading ? (
        <BaseLoader minH="200px" />
      ) : shown.length === 0 ? (
        <Text fontSize="sm" color="fg.muted" textAlign="center" py={8}>
          {searching ? t("list.no_match", { search: search.trim() }) : t("hierarchy.empty")}
        </Text>
      ) : (
        <Box as="ul" m={0} p={0} borderTopWidth="1px" borderColor="border.muted">
          {shown.map((node) => (
            <CategoryTreeRow
              key={node.item.id}
              node={node}
              openIds={openIds}
              allOpen={searching}
              canManage={canManage}
              onToggle={toggle}
              onAction={(action, row) => setDialog({ action, node: row })}
            />
          ))}
        </Box>
      )}

      {dialog?.action === "add" && (
        <AddCategoryDialog
          level={((target?.level ?? 0) + 1) as CategoryLevel}
          parent={target ? { id: target.item.id, path: pathOf(target) } : undefined}
          onClose={() => {
            // The row it was added under opens, so the new one is in sight.
            if (target) setOpenIds((current) => new Set(current).add(target.item.id));
            close();
          }}
        />
      )}
      {dialog?.action === "edit" && target && (
        <EditCategoryDialog
          item={target.item}
          type={kindOf[target.level]}
          onClose={close}
        />
      )}
      {dialog?.action === "delete" && target && (
        <DeleteCategoryDialog
          isOpen
          setIsOpen={(open) => !open && close()}
          item={target.item}
          type={kindOf[target.level]}
        />
      )}
    </BaseCard>
  );
}
