import {
  HStack,
  Text,
  VStack,
  Button,
  Badge,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetChecklists } from "@/dashboard/ppms/hooks/ppmsQueries";
import { useEffect, useState } from "react";
import ImportPpmChecklistsModal from "@/dashboard/ppms/components/ImportPpmChecklistsModal";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import PPMChecklistForm from "@/dashboard/ppms/components/PPMChecklistForm";
import { LuPlus } from "react-icons/lu";
import { useParams } from "react-router";
import OnboardingChecklistsTable from "../tables/OnboardingChecklistsTable";
import { useDeletePPMChecklist } from "@/dashboard/ppms/hooks/ppmsMutations";
import type { ChecklistType } from "@/dashboard/ppms/types/ppms.types";

interface PpmChecklistsStepProps {
  onUpdate: (count: number) => void;
}

export default function PpmChecklistsStep({
  onUpdate,
}: PpmChecklistsStepProps) {
  const { t, i18n } = useTranslation(["onboarding", "ppms"]);
  const { id: siteId } = useParams();
  const [isAddOpen, setIsAddOpen] = useState(false);
  const [editId, setEditId] = useState<string | number | null>(null);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [selectedChecklist, setSelectedChecklist] = useState<ChecklistType | null>(null);

  const [params, setParams] = useState<any>({
    page: 1,
    per_page: 10,
    site_id: siteId,
  });

  const { data: checklistsData, isFetching } = useGetChecklists(params);
  const { mutate: deleteChecklist, isPending: isDeleting } = useDeletePPMChecklist();

  const checklists = checklistsData?.data?.data || [];
  const meta = checklistsData?.data?.meta;
  const count = meta?.total || 0;

  useEffect(() => {
    onUpdate(count);
  }, [count, onUpdate]);

  const handlePageChange = (page: number) => {
    setParams((prev: any) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (per_page: string) => {
    setParams((prev: any) => ({ ...prev, per_page: Number(per_page), page: 1 }));
  };

  const handleSearch = (search_key: string) => {
    setParams((prev: any) => ({ ...prev, search_key, page: 1 }));
  };

  const handleDelete = () => {
    if (selectedChecklist) {
      deleteChecklist(selectedChecklist.id, {
        onSuccess: () => {
          setIsDeleteOpen(false);
          setSelectedChecklist(null);
        },
      });
    }
  };

  return (
    <VStack align="stretch" gap={4}>
      <BaseDialog
        title={t("onboarding:modals.delete_checklist")}
        description={t("onboarding:modals.delete_checklist_desc")}
        open={isDeleteOpen}
        onOpenChange={(e) => setIsDeleteOpen(e.open)}
      >
        <Text mb="4">
          {t("onboarding:modals.confirm_delete_msg")}{" "}
          <Badge colorPalette="red">
            {selectedChecklist?.name?.[i18n.language as "en" | "ar"]}
          </Badge>
          ?
        </Text>
        <HStack justify="end" gap={3}>
          <Button variant="outline" onClick={() => setIsDeleteOpen(false)}>
            {t("onboarding:actions.cancel")}
          </Button>
          <Button
            colorPalette="red"
            loading={isDeleting}
            onClick={handleDelete}
          >
            {t("onboarding:actions.delete")}
          </Button>
        </HStack>
      </BaseDialog>

      <OnboardingChecklistsTable
        items={checklists}
        isLoading={isFetching}
        total={count}
        page={params.page}
        pageSize={params.per_page}
        onPageChange={handlePageChange}
        onPageSizeChange={handlePageSizeChange}
        onSearch={handleSearch}
        onEdit={(item) => setEditId(item.id)}
        onDelete={(item) => {
           setSelectedChecklist(item);
           setIsDeleteOpen(true);
        }}
        tableHeadingSlot={
          <HStack justify="space-between" w="full">
            <Text fontWeight="semibold">
              {t("onboarding:lists.checklists_list")} ({count})
            </Text>
            <HStack>
              <ImportPpmChecklistsModal params={{ site_id: siteId }} />
              <Button size="sm" onClick={() => setIsAddOpen(true)}>
                <LuPlus /> {t("onboarding:actions.add_checklist")}
              </Button>
            </HStack>
          </HStack>
        }
      />

      <BaseDialog
        open={isAddOpen || !!editId}
        onOpenChange={(e) => {
          if (!e.open) {
            setIsAddOpen(false);
            setEditId(null);
          }
        }}
        title={
          editId
            ? t("onboarding:actions.edit_checklist", { defaultValue: "Edit Checklist" })
            : t("onboarding:actions.add_checklist")
        }
      >
        <PPMChecklistForm
          id={editId || undefined}
          onSuccess={() => {
            setIsAddOpen(false);
            setEditId(null);
          }}
        />
      </BaseDialog>
    </VStack>
  );
}
