import {
  HStack,
  Text,
  VStack,
  Button,
  Badge,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetWorkPermits } from "@/dashboard/safety/hooks/safetyQueries";
import { useEffect, useState } from "react";
import ImportWorkPermitsModal from "@/dashboard/safety/components/ImportWorkPermitsModal";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import WorkPermitForm from "@/dashboard/safety/components/createWorkPermit/WorkPermitForm";
import { LuPlus } from "react-icons/lu";
import { useParams } from "react-router";
import OnboardingWorkPermitsTable from "../tables/OnboardingWorkPermitsTable";
import { useDeleteWorkPermit } from "@/dashboard/safety/hooks/safetyMutations";
import type { WorkPermitType } from "@/dashboard/safety/types/safety.types";

interface WorkPermitsStepProps {
  onUpdate: (count: number) => void;
}

export default function WorkPermitsStep({ onUpdate }: WorkPermitsStepProps) {
  const { t } = useTranslation("safety");
  const { id: siteId } = useParams();
  const [isAddOpen, setIsAddOpen] = useState(false);
  const [editId, setEditId] = useState<string | number | null>(null);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [selectedPermit, setSelectedPermit] = useState<WorkPermitType | null>(null);

  const [params, setParams] = useState<any>({
    page: 1,
    per_page: 10,
    site_id: siteId,
  });

  const { data: permitsData, isFetching } = useGetWorkPermits(params);
  const { mutate: deletePermit, isPending: isDeleting } = useDeleteWorkPermit();

  const permits = permitsData?.data?.data || [];
  const meta = permitsData?.data?.meta;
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
    if (selectedPermit) {
      deletePermit(selectedPermit.id, {
        onSuccess: () => {
          setIsDeleteOpen(false);
          setSelectedPermit(null);
        },
      });
    }
  };

  return (
    <VStack align="stretch" gap={4}>
      <BaseDialog
        title={t("onboarding:modals.delete_permit")}
        description={t("onboarding:modals.delete_permit_desc")}
        open={isDeleteOpen}
        onOpenChange={(e) => setIsDeleteOpen(e.open)}
      >
        <Text mb="4">
          {t("onboarding:modals.confirm_delete_msg")}{" "}
          <Badge colorPalette="red">{selectedPermit?.name}</Badge>?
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

      <OnboardingWorkPermitsTable
        items={permits}
        isLoading={isFetching}
        total={count}
        page={params.page}
        pageSize={params.per_page}
        onPageChange={handlePageChange}
        onPageSizeChange={handlePageSizeChange}
        onSearch={handleSearch}
        onEdit={(item) => setEditId(item.id)}
        onDelete={(item) => {
           setSelectedPermit(item);
           setIsDeleteOpen(true);
        }}
        tableHeadingSlot={
          <HStack justify="space-between" w="full">
            <Text fontWeight="semibold">
              {t("onboarding:lists.permits_list")} ({count})
            </Text>
            <HStack>
              <ImportWorkPermitsModal params={{ site_id: siteId }} />
              <Button size="sm" onClick={() => setIsAddOpen(true)}>
                <LuPlus /> {t("onboarding:actions.add_permit")}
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
            ? t("onboarding:actions.edit_permit", { defaultValue: "Edit Permit" })
            : t("onboarding:actions.add_permit")
        }
      >
        <WorkPermitForm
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

