import { HStack, IconButton } from "@chakra-ui/react";
import { FiEdit, FiEye, FiTrash2 } from "react-icons/fi";
import { a11yLabel } from "@/core/utils/a11y";

export default function ActionButtons({
  name,
  onView,
  onEdit,
  onDelete,
}: {
  /** What the row is about, so each button says what it acts on. */
  name?: string;
  onView?: { onClick: () => void };
  onEdit?: { onClick: () => void };
  onDelete?: { onClick: () => void };
}) {
  const label = (key: string) => (name ? `${a11yLabel(key)}: ${name}` : a11yLabel(key));

  return (
    <HStack gap="1">
      {onView && (
        <IconButton aria-label={label("view")} size="xs" variant="ghost" color="fg.muted" onClick={onView.onClick}>
          <FiEye />
        </IconButton>
      )}
      {onEdit && (
        <IconButton aria-label={label("edit")} size="xs" variant="ghost" color="fg.muted" onClick={onEdit.onClick}>
          <FiEdit />
        </IconButton>
      )}
      {onDelete && (
        <IconButton aria-label={label("delete")} size="xs" variant="ghost" color="fg.error" onClick={onDelete.onClick}>
          <FiTrash2 />
        </IconButton>
      )}
    </HStack>
  );
}
