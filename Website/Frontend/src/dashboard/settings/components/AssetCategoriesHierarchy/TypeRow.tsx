import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { HStack, Text } from "@chakra-ui/react";
import ActionButtons from "./ActionButtons";
import type { TypeItem } from "../../types/settings.types";
import i18n from "@/core/lib/i18n";
import { useState } from "react";
import DeleteCategoryDialog from "./DeleteCategoryDialog";
import EditCategoryDialog from "./EditCategoryDialog";

export default function TypeRow({ type }: { type: TypeItem }) {
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [isEditOpen, setIsEditOpen] = useState(false);
  const lang = i18n.language as "ar" | "en";
  return (
    <HStack
      justify="space-between"
      px="4"
      py="3"
      bg="green.50/50"
      borderRadius="md"
      borderWidth="1px"
      borderColor="green.100"
    >
      <Text fontSize="sm" color="gray.700">
        {type.name[lang]}
      </Text>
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
      <DeleteCategoryDialog
        isOpen={isDeleteOpen}
        setIsOpen={setIsDeleteOpen}
        item={type}
        type="type"
      />
      <EditCategoryDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={type}
        type="type"
      />
    </HStack>
  );
}
