import api from "./client";
import type { AlertItem } from "../types";

export const fetchAlerts = async (): Promise<{
  items: AlertItem[];
  unseen: number;
}> => {
  const response = await api.get<{
    data: { items: AlertItem[]; unseen: number };
  }>("/alerts");
  return response.data.data;
};

export const markAlertSeen = async (alertId: number): Promise<void> => {
  await api.post(`/alerts/${alertId}/seen`);
};
