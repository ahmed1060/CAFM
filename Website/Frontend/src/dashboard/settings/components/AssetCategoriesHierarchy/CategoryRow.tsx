import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import { FiChevronDown, FiChevronRight } from "react-icons/fi";
import ActionButtons from "./ActionButtons";
import SubcategoryRow from "./SubcategoryRow";
import { useState } from "react";
import type { Category, SubCategory } from "../../types/settings.types";
import i18n from "@/core/lib/i18n";
import { useGetCategories } from "../../hooks/settingsQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useTranslation } from "react-i18next";
import DeleteCategoryDialog from "./DeleteCategoryDialog";
import EditCategoryDialog from "./EditCategoryDialog";
import { keyboardClick } from "@/core/utils/a11y";

export default function CategoryRow({ category }: { category: Category }) {
  const { t } = useTranslation("settings");
  const [open, setOpen] = useState(false);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [isEditOpen, setIsEditOpen] = useState(false);
  const lang = i18n.language as "ar" | "en";

  const { data: subcategories, isLoading } = useGetCategories({
    level: 2,
    parent_id: category.id,
  });

  return (
    <Box
      bg="white"
      borderRadius="md"
      borderWidth="1px"
      borderColor="gray.200"
      overflow="hidden"
      shadow="xs"
    >
      <HStack justify="space-between" px="6" py="5">
        <HStack gap="3" cursor="pointer" {...keyboardClick} onClick={() => setOpen(!open)}>
          {open ? <FiChevronDown size={18} /> : <FiChevronRight size={18} />}
          <Text fontWeight="bold" fontSize="md" color="gray.800">
            {category.name[lang]}
          </Text>
          <Badge fontSize="xs" variant="outline" borderRadius="full">
            {category.sub_categories_count || 0} {t("hierarchy.subcategories")}
          </Badge>
        </HStack>
        <PermissionGuard permission="settings.manage_categories">
          <ActionButtons
            onEdit={{
              onClick: () => setIsEditOpen(true),
            }}
            onDelete={{
              onClick: () => setIsDeleteOpen(true),
            }}
          />
        </PermissionGuard>
      </HStack>

      <DeleteCategoryDialog
        isOpen={isDeleteOpen}
        setIsOpen={setIsDeleteOpen}
        item={category}
        type="category"
      />

      <EditCategoryDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={category}
        type="category"
      />

      {open && (
        <VStack gap="4" px="6" pb="6" align="stretch">
          {isLoading ? (
            <BaseLoader minH="50px" />
          ) : (
            subcategories?.map((sub) => (
              <SubcategoryRow key={sub.id} sub={sub as any as SubCategory} />
            ))
          )}
        </VStack>
      )}
    </Box>
  );
}
