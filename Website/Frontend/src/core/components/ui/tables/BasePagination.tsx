import { ButtonGroup, IconButton, Pagination } from "@chakra-ui/react";
import { LuChevronLeft, LuChevronRight } from "react-icons/lu";
import { a11yLabel } from "@/core/utils/a11y";

export default function BasePagination({
  length,
  pageSize,
  page,
  onPageChange,
}: {
  length: number;
  pageSize: number;
  page: number;
  onPageChange: (page: number) => void;
}) {
  return (
    <Pagination.Root count={length} pageSize={pageSize} page={page}>
      <ButtonGroup variant="ghost" size="sm" wrap="wrap">
        <Pagination.PrevTrigger asChild>
          <IconButton aria-label={a11yLabel("previous")} onClick={() => onPageChange(page - 1)}>
            <LuChevronLeft className="rtl-flip" />
          </IconButton>
        </Pagination.PrevTrigger>

        <Pagination.Items
          render={(page) => (
            <IconButton
              variant={{ base: "ghost", _selected: "outline" }}
              onClick={() => onPageChange(page.value)}
            >
              {page.value}
            </IconButton>
          )}
        />

        <Pagination.NextTrigger asChild>
          <IconButton aria-label={a11yLabel("next")} onClick={() => onPageChange(page + 1)}>
            <LuChevronRight className="rtl-flip" />
          </IconButton>
        </Pagination.NextTrigger>
      </ButtonGroup>
    </Pagination.Root>
  );
}
