import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import { FiChevronDown, FiChevronRight } from "react-icons/fi";
import ActionButtons from "./ActionButtons";
import TypeRow from "./TypeRow";
import { useState } from "react";
import type { SubCategory, TypeItem } from "../../types/settings.types";
import i18n from "@/core/lib/i18n";
import { useGetCategories } from "../../hooks/settingsQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useTranslation } from "react-i18next";
import DeleteCategoryDialog from "./DeleteCategoryDialog";
import EditCategoryDialog from "./EditCategoryDialog";
import { keyboardClick } from "@/core/utils/a11y";

export default function SubcategoryRow({ sub }: { sub: SubCategory }) {
  const { t } = useTranslation("settings");
  const [open, setOpen] = useState(false);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [isEditOpen, setIsEditOpen] = useState(false);
  const lang = i18n.language as "ar" | "en";

  const { data: types, isLoading } = useGetCategories({
    level: 3,
    parent_id: sub.id,
  });
  return (
    <Box
      bg="blue.50/50"
      borderRadius="md"
      borderWidth="1px"
      borderColor="blue.100"
      overflow="hidden"
    >
      <HStack justify="space-between" px="5" py="3">
        <HStack gap="2" cursor="pointer" {...keyboardClick} onClick={() => setOpen(!open)}>
          {open ? <FiChevronDown size={16} /> : <FiChevronRight size={16} />}
          <Text fontWeight="semibold" fontSize="sm" color="gray.800">
            {sub.name[lang]}
          </Text>
          <Badge
            fontSize="xs"
            variant="subtle"
            colorPalette="blue"
            borderRadius="full"
          >
            {sub.types_count || 0} {t("hierarchy.types")}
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
        item={sub}
        type="subcategory"
      />

      <EditCategoryDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={sub}
        type="subcategory"
      />

      {open && (
        <VStack gap="2" px="5" pb="4" align="stretch">
          {isLoading ? (
            <BaseLoader minH="40px" />
          ) : (
            types?.map((type) => (
              <TypeRow key={type.id} type={type as any as TypeItem} />
            ))
          )}
        </VStack>
      )}
    </Box>
  );
}
